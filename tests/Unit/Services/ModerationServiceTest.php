<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\AuditLog;
use App\Models\Review;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\ModerationService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryAuditLogRepository;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryOfferRepository;
use Tests\Fakes\InMemoryReviewRepository;
use Tests\Fakes\InMemoryServiceRequestRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\TestEvents;

/** FR-4.2, 4.3, 4.5 and the audit trail (FR-4.7) on in-memory repositories. */
final class ModerationServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryServiceRequestRepository $requests;
    private InMemoryOfferRepository $offers;
    private InMemoryReviewRepository $reviews;
    private InMemoryNotificationRepository $notifications;
    private InMemoryAuditLogRepository $audit;
    private ModerationService $service;
    private User $admin;
    private User $customer;
    private User $karim; // unverified plumber

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->offers = new InMemoryOfferRepository();
        $this->requests = new InMemoryServiceRequestRepository($this->offers);
        $this->offers->linkRequests($this->requests);
        $this->reviews = new InMemoryReviewRepository();
        $this->notifications = new InMemoryNotificationRepository();
        $this->audit = new InMemoryAuditLogRepository();

        $this->admin = $this->users->add(new User(null, User::ROLE_ADMIN, 'HomeFix Admin', 'admin@homefix.com', null, 'x'));
        $this->customer = $this->users->add(new User(null, User::ROLE_CUSTOMER, 'Sara Ahmed', 'sara@example.com', '01001234567', 'x'));
        $this->karim = $this->users->addTechnician(
            new User(null, User::ROLE_TECHNICIAN, 'Karim Adel', 'karim@example.com', '01111111111', 'x'),
            new TechnicianProfile(0, 1)
        );

        $this->service = new ModerationService(
            $this->users, $this->requests, $this->offers, $this->reviews, TestEvents::dispatcher($this->notifications, $this->audit)
        );
    }

    private function ruleError(callable $fn): string
    {
        try {
            $fn();
        } catch (BusinessRuleException $e) {
            return $e->getMessage();
        }
        self::fail('Expected BusinessRuleException');
    }

    /** @return array<string, string> */
    private function validationErrors(callable $fn): array
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        self::fail('Expected ValidationException');
    }

    // ----- FR-4.2 -----

    public function testVerifyRecordsTheAdminNotifiesAndAudits(): void
    {
        $id = (int) $this->karim->id();
        $this->service->verifyTechnician($this->admin, $id);

        self::assertTrue($this->users->technicianProfile($id)?->isVerified());
        self::assertSame($this->admin->id(), $this->users->verifiedBy[$id]);
        self::assertSame([$id], $this->notifications->recipients());
        self::assertSame('/technician/requests', $this->notifications->sent[0]['link']);
        self::assertSame([AuditLog::TECHNICIAN_VERIFY], $this->audit->actions());
        self::assertSame($id, $this->audit->last()?->targetId());
        self::assertSame(ModerationService::ALREADY_VERIFIED, $this->ruleError(fn () => $this->service->verifyTechnician($this->admin, $id)));
    }

    public function testRevokeKeepsTheReasonInTheNotificationAndAudit(): void
    {
        $id = (int) $this->karim->id();
        self::assertSame(ModerationService::NOT_VERIFIED, $this->ruleError(fn () => $this->service->revokeTechnician($this->admin, $id)));

        $this->service->verifyTechnician($this->admin, $id);
        $this->service->revokeTechnician($this->admin, $id, ['reason' => '  Expired licence  ']);

        self::assertFalse($this->users->technicianProfile($id)?->isVerified());
        self::assertNull($this->users->verifiedBy[$id]);
        self::assertStringEndsWith('Reason: Expired licence', $this->notifications->sent[1]['message']);
        self::assertSame('Expired licence', $this->audit->last()?->reason());
        self::assertSame(AuditLog::TECHNICIAN_REVOKE, $this->audit->last()?->action());
    }

    public function testVerificationTargetsTechniciansOnly(): void
    {
        $this->expectException(HttpException::class);
        $this->service->verifyTechnician($this->admin, (int) $this->customer->id());
    }

    // ----- FR-4.3 -----

    public function testSuspendAndReactivateToggleStatusWithGuards(): void
    {
        $id = (int) $this->customer->id();
        $this->service->suspendUser($this->admin, $id, ['reason' => 'Spam requests']);

        self::assertFalse($this->users->findById($id)?->isActive());
        self::assertSame(ModerationService::ALREADY_SUSPENDED, $this->ruleError(fn () => $this->service->suspendUser($this->admin, $id)));
        self::assertSame([], $this->notifications->sent, 'A suspended user is not notified (they cannot sign in)');

        $this->service->reactivateUser($this->admin, $id);
        self::assertTrue($this->users->findById($id)?->isActive());
        self::assertSame([$id], $this->notifications->recipients());
        self::assertSame('/customer/dashboard', $this->notifications->sent[0]['link']);
        self::assertSame(ModerationService::ALREADY_ACTIVE, $this->ruleError(fn () => $this->service->reactivateUser($this->admin, $id)));
        self::assertSame([AuditLog::USER_SUSPEND, AuditLog::USER_REACTIVATE], $this->audit->actions());
        self::assertSame('Spam requests', $this->audit->entries[0]->reason());
    }

    public function testAdminAccountsCannotBeSuspendedHere(): void
    {
        self::assertSame(ModerationService::ADMIN_PROTECTED, $this->ruleError(fn () => $this->service->suspendUser($this->admin, (int) $this->admin->id())));
        self::assertSame([], $this->audit->entries);
    }

    public function testOptionalReasonIsLengthChecked(): void
    {
        $errors = $this->validationErrors(fn () => $this->service->suspendUser($this->admin, (int) $this->customer->id(), ['reason' => str_repeat('x', 501)]));
        self::assertArrayHasKey('reason', $errors);
        self::assertTrue($this->users->findById((int) $this->customer->id())?->isActive(), 'Nothing changed');
    }

    // ----- FR-4.5 requests -----

    public function testCancelRequiresAReason(): void
    {
        $id = $this->requests->seed((int) $this->customer->id());

        self::assertArrayHasKey('cancel_reason', $this->validationErrors(fn () => $this->service->cancelRequest($this->admin, $id, ['cancel_reason' => '   '])));
        self::assertArrayHasKey('cancel_reason', $this->validationErrors(fn () => $this->service->cancelRequest($this->admin, $id, ['cancel_reason' => 'abc'])));
        self::assertSame(RequestStatus::PENDING, $this->requests->rows[$id]['status']);
    }

    public function testCancelNotifiesCustomerAndOfferingTechniciansAndAudits(): void
    {
        $customerId = (int) $this->customer->id();
        $id = $this->requests->seed($customerId);
        $this->offers->add($id, 50, 400.0);
        $this->offers->add($id, 51, 450.0);

        $this->service->cancelRequest($this->admin, $id, ['cancel_reason' => ' Fake listing ']);

        self::assertSame(RequestStatus::CANCELLED, $this->requests->rows[$id]['status']);
        self::assertSame('Fake listing', $this->requests->rows[$id]['cancel_reason']);
        self::assertSame($this->admin->id(), $this->requests->rows[$id]['cancelled_by']);
        self::assertSame([OfferStatus::REJECTED, OfferStatus::REJECTED], array_column($this->offers->rows, 'status'));
        self::assertSame([$customerId, 50, 51], $this->notifications->recipients());
        self::assertStringContainsString('Reason: Fake listing', $this->notifications->sent[0]['message']);
        self::assertSame(AuditLog::REQUEST_CANCEL, $this->audit->last()?->action());
        self::assertSame('Fake listing', $this->audit->last()?->reason());
    }

    public function testAdminCanStopAJobInProgressButNotAFinishedOne(): void
    {
        $inProgress = $this->requests->seed((int) $this->customer->id(), RequestStatus::IN_PROGRESS, 77);
        $completed = $this->requests->seed((int) $this->customer->id(), RequestStatus::COMPLETED, 77);

        $this->service->cancelRequest($this->admin, $inProgress, ['cancel_reason' => 'Unsafe work reported']);
        self::assertSame(RequestStatus::CANCELLED, $this->requests->rows[$inProgress]['status']);
        self::assertContains(77, $this->notifications->recipients(), 'The assigned technician is told');

        self::assertSame(ModerationService::NOT_CANCELLABLE, $this->ruleError(fn () => $this->service->cancelRequest($this->admin, $completed, ['cancel_reason' => 'Too late now'])));
        self::assertSame(ModerationService::NOT_CANCELLABLE, $this->ruleError(fn () => $this->service->cancelRequest($this->admin, $inProgress, ['cancel_reason' => 'Twice is refused'])));
    }

    public function testCancelUnknownRequestIs404(): void
    {
        $this->expectException(HttpException::class);
        $this->service->cancelRequest($this->admin, 999, ['cancel_reason' => 'Does not exist']);
    }

    public function testRequestListFilterIgnoresUnknownStatuses(): void
    {
        $this->requests->seed(1);
        $this->requests->seed(1, RequestStatus::COMPLETED, 5);

        self::assertCount(2, $this->service->requests('bogus'));
        self::assertCount(1, $this->service->requests(RequestStatus::COMPLETED));
    }

    // ----- FR-4.5 reviews -----

    public function testHideAndRestoreReviewWithAudit(): void
    {
        $review = $this->reviews->create(new Review(null, 1, (int) $this->customer->id(), (int) $this->karim->id(), 1, 'Rude words'));
        $id = (int) $review->id();

        $this->service->hideReview($this->admin, $id, ['reason' => 'Offensive language']);
        self::assertTrue($this->reviews->findById($id)?->isHidden());
        self::assertSame($this->admin->id(), $this->reviews->hiddenBy[$id]);
        self::assertSame(ModerationService::ALREADY_HIDDEN, $this->ruleError(fn () => $this->service->hideReview($this->admin, $id)));

        $this->service->restoreReview($this->admin, $id);
        self::assertFalse($this->reviews->findById($id)?->isHidden());
        self::assertSame(ModerationService::ALREADY_VISIBLE, $this->ruleError(fn () => $this->service->restoreReview($this->admin, $id)));
        self::assertSame([AuditLog::REVIEW_HIDE, AuditLog::REVIEW_RESTORE], $this->audit->actions());
        self::assertSame('Offensive language', $this->audit->entries[0]->reason());
    }

    public function testDirectoriesComeFromTheRepository(): void
    {
        self::assertCount(1, $this->service->technicians());
        self::assertSame('Karim Adel', $this->service->technicians()[0]['user']->fullName());
        self::assertCount(1, $this->service->customers());
    }
}
