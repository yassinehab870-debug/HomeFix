<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\HttpException;
use App\Models\User;
use App\Services\NotificationService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryNotificationRepository;

/** FR-5.1 notification history, open-and-mark-read, and the redirect guard. */
final class NotificationServiceTest extends TestCase
{
    private InMemoryNotificationRepository $repo;
    private NotificationService $service;
    private User $sara;
    private User $karim;

    protected function setUp(): void
    {
        $this->repo = new InMemoryNotificationRepository();
        $this->service = new NotificationService($this->repo);
        $this->sara = $this->user(8, User::ROLE_CUSTOMER);
        $this->karim = $this->user(18, User::ROLE_TECHNICIAN);
    }

    public function testPagesNewestFirstAndClampsThePageNumber(): void
    {
        for ($i = 1; $i <= NotificationService::PAGE_SIZE + 5; $i++) {
            $this->repo->create(8, 'Message ' . $i);
        }
        $this->repo->create(18, 'Not Sara\'s');

        $first = $this->service->page($this->sara);
        $this->assertSame(25, $first['total']);
        $this->assertSame(2, $first['pages']);
        $this->assertSame(25, $first['unread']);
        $this->assertCount(NotificationService::PAGE_SIZE, $first['items']);
        $this->assertSame('Message 25', $first['items'][0]->message());

        $last = $this->service->page($this->sara, 99);
        $this->assertSame(2, $last['page']);
        $this->assertCount(5, $last['items']);
        $this->assertSame('Message 1', $last['items'][4]->message());
    }

    public function testEmptyHistoryHasOnePage(): void
    {
        $page = $this->service->page($this->sara);
        $this->assertSame(['items' => [], 'total' => 0, 'unread' => 0, 'page' => 1, 'pages' => 1], $page);
    }

    public function testOpenMarksReadAndReturnsTheLink(): void
    {
        $this->repo->create(8, 'New offer', '/customer/requests/12');

        $this->assertSame('/customer/requests/12', $this->service->open($this->sara, 1));
        $this->assertSame(0, $this->service->unreadCount($this->sara));
    }

    public function testOpenRefusesExternalLinks(): void
    {
        $this->repo->create(8, 'Odd link', '//evil.example/phish');

        $this->assertSame('/notifications', $this->service->open($this->sara, 1));
        $this->assertSame(0, $this->service->unreadCount($this->sara), 'still marked read');
    }

    public function testCannotOpenOrMarkSomeoneElsesNotification(): void
    {
        $this->repo->create(18, 'Your offer was accepted', '/technician/jobs');

        try {
            $this->service->open($this->sara, 1);
            $this->fail('Expected 404');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->statusCode());
        }
        $this->expectException(HttpException::class);
        $this->service->markRead($this->sara, 1);
    }

    public function testMarkAllReadOnlyTouchesTheUser(): void
    {
        $this->repo->create(8, 'a');
        $this->repo->create(8, 'b');
        $this->repo->create(18, 'c');

        $this->service->markAllRead($this->sara);
        $this->assertSame(0, $this->service->unreadCount($this->sara));
        $this->assertSame(1, $this->service->unreadCount($this->karim));
    }

    /** @dataProvider links */
    public function testSafeLink(?string $link, ?string $expected): void
    {
        $this->assertSame($expected, NotificationService::safeLink($link));
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    public function links(): array
    {
        return [
            'internal path'   => ['/technician/jobs', '/technician/jobs'],
            'with query'      => ['/customer/requests?status=pending', '/customer/requests?status=pending'],
            'null'            => [null, null],
            'protocol rel.'   => ['//evil.example', null],
            'backslash trick' => ['/\\evil.example', null],
            'absolute url'    => ['https://evil.example', null],
            'javascript'      => ['javascript:alert(1)', null],
            'relative'        => ['customer/requests', null],
            'header split'    => ["/ok\r\nLocation: https://evil.example", null],
        ];
    }

    private function user(int $id, int $role): User
    {
        return User::fromRow(['id' => $id, 'role_id' => $role, 'full_name' => 'User ' . $id, 'email' => "u{$id}@example.com", 'password' => 'x']);
    }
}
