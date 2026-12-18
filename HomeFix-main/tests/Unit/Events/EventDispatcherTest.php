<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use App\Events\AdminActionPerformed;
use App\Events\DomainEvent;
use App\Events\EventDispatcher;
use App\Events\JobStarted;
use App\Events\NotifiesUsers;
use App\Events\OfferAccepted;
use App\Events\RequestCancelledByAdmin;
use App\Events\UserSuspended;
use App\Listeners\ListenerInterface;
use App\Listeners\NotifyPartiesListener;
use App\Listeners\WriteAuditLogListener;
use App\Models\AuditLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AuditService;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Tests\Fakes\InMemoryAuditLogRepository;
use Tests\Fakes\InMemoryNotificationRepository;

/** Observer pattern: dispatcher, listeners and the notices each event produces. */
final class EventDispatcherTest extends TestCase
{
    public function testListenersRunInSubscriptionOrderForMatchingTypesOnly(): void
    {
        $calls = [];
        $events = new EventDispatcher();
        $events->listen(DomainEvent::class, $this->spy('all', $calls));
        $events->listen(NotifiesUsers::class, $this->spy('notifies', $calls));
        $events->listen(UserSuspended::class, $this->spy('suspended', $calls));

        $events->dispatch(new JobStarted($this->request(), $this->user(7, User::ROLE_TECHNICIAN)));
        $this->assertSame(['all:JobStarted', 'notifies:JobStarted'], $calls);

        $calls = [];
        $events->dispatch(new UserSuspended($this->user(1, User::ROLE_ADMIN), $this->user(8, User::ROLE_CUSTOMER)));
        $this->assertSame(['all:UserSuspended', 'suspended:UserSuspended'], $calls);
    }

    public function testSameListenerSubscribedTwiceRunsOnce(): void
    {
        $calls = [];
        $listener = $this->spy('x', $calls);
        $events = new EventDispatcher();
        $events->listen(DomainEvent::class, $listener);
        $events->listen(JobStarted::class, $listener);

        $events->dispatch(new JobStarted($this->request(), $this->user(7, User::ROLE_TECHNICIAN)));
        $this->assertSame(['x:JobStarted'], $calls);
    }

    public function testFailingListenerIsRethrownWithoutErrorHandler(): void
    {
        $events = new EventDispatcher();
        $events->listen(DomainEvent::class, $this->failing());

        $this->expectException(RuntimeException::class);
        $events->dispatch(new JobStarted($this->request(), $this->user(7, User::ROLE_TECHNICIAN)));
    }

    public function testErrorHandlerKeepsLaterListenersRunning(): void
    {
        $errors = [];
        $calls = [];
        $events = new EventDispatcher(static function (Throwable $e, DomainEvent $event) use (&$errors): void {
            $errors[] = $event->name() . ': ' . $e->getMessage();
        });
        $events->listen(DomainEvent::class, $this->failing());
        $events->listen(DomainEvent::class, $this->spy('after', $calls));

        $events->dispatch(new JobStarted($this->request(), $this->user(7, User::ROLE_TECHNICIAN)));
        $this->assertSame(['JobStarted: mail server down'], $errors);
        $this->assertSame(['after:JobStarted'], $calls);
    }

    public function testNotifyListenerWritesEveryNotice(): void
    {
        $notifications = new InMemoryNotificationRepository();
        $listener = new NotifyPartiesListener($notifications);

        $listener->handle(new OfferAccepted($this->request(), 7, 1500.0, [9, 10, 9]));
        $this->assertSame([7, 9, 10], $notifications->recipients());
        $this->assertStringContainsString('accepted for 1,500 EGP', $notifications->sent[0]['message']);
        $this->assertSame('/technician/offers', $notifications->sent[1]['link']);

        // Not every event notifies anyone.
        $listener->handle(new UserSuspended($this->user(1, User::ROLE_ADMIN), $this->user(8, User::ROLE_CUSTOMER)));
        $this->assertCount(3, $notifications->sent);
    }

    public function testAuditListenerRecordsAdminEventsOnly(): void
    {
        $logs = new InMemoryAuditLogRepository();
        $listener = new WriteAuditLogListener(new AuditService($logs));
        $admin = $this->user(1, User::ROLE_ADMIN);

        $listener->handle(new JobStarted($this->request(), $this->user(7, User::ROLE_TECHNICIAN)));
        $this->assertSame([], $logs->actions());

        $listener->handle(new AdminActionPerformed($admin, AuditLog::CATEGORY_CREATE, AuditLog::TARGET_CATEGORY, 4, '   '));
        $listener->handle(new RequestCancelledByAdmin($admin, $this->request(), 'Duplicate request', [9]));
        $this->assertSame([AuditLog::CATEGORY_CREATE, AuditLog::REQUEST_CANCEL], $logs->actions());
        $this->assertNull($logs->entries[0]->reason(), 'blank reasons are stored as NULL');
        $this->assertSame(18, $logs->last()->targetId());
        $this->assertSame('Duplicate request', $logs->last()->reason());
        $this->assertSame(1, $logs->last()->adminId());
    }

    public function testAdminCancellationTellsCustomerAssignedAndPendingTechnicians(): void
    {
        $event = new RequestCancelledByAdmin($this->user(1, User::ROLE_ADMIN), $this->request(7), 'Spam listing', [9, 9, 10]);
        $notices = $event->notices();

        $this->assertSame([3, 7, 9, 10], array_map(static fn ($n): int => $n->userId, $notices));
        $this->assertStringContainsString('Reason: Spam listing', $notices[0]->message);
        $this->assertSame('/customer/requests/18', $notices[0]->link);
    }

    // ----- helpers -----

    private function request(?int $assignedTechnicianId = null): ServiceRequest
    {
        return ServiceRequest::fromRow([
            'id' => 18, 'customer_id' => 3, 'category_id' => 1, 'title' => 'Broken AC',
            'description' => 'The AC stopped cooling yesterday evening.', 'urgency' => 'normal',
            'status' => $assignedTechnicianId === null ? 'pending' : 'accepted',
            'assigned_technician_id' => $assignedTechnicianId,
        ]);
    }

    private function user(int $id, int $role): User
    {
        return User::fromRow([
            'id' => $id, 'role_id' => $role,
            'full_name' => 'User ' . $id, 'email' => "u{$id}@example.com", 'password' => 'x', 'status' => 'active',
        ]);
    }

    /** @param string[] $calls */
    private function spy(string $label, array &$calls): ListenerInterface
    {
        return new class ($label, $calls) implements ListenerInterface {
            /** @param string[] $calls */
            public function __construct(private string $label, private array &$calls)
            {
            }

            public function handle(DomainEvent $event): void
            {
                $this->calls[] = $this->label . ':' . $event->name();
            }
        };
    }

    private function failing(): ListenerInterface
    {
        return new class () implements ListenerInterface {
            public function handle(DomainEvent $event): void
            {
                throw new RuntimeException('mail server down');
            }
        };
    }
}
