<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Repositories\NotificationRepositoryInterface;

final class InMemoryNotificationRepository implements NotificationRepositoryInterface
{
    /** @var array<int, array{user_id: int, message: string, link: ?string, read: bool}> */
    public array $sent = [];

    public function latestForUser(int $userId, int $limit = 10): array
    {
        return [];
    }

    public function unreadCount(int $userId): int
    {
        return count(array_filter($this->sent, static fn (array $n): bool => $n['user_id'] === $userId && !$n['read']));
    }

    public function markRead(int $id, int $userId): bool
    {
        return false;
    }

    public function markAllRead(int $userId): void
    {
    }

    public function create(int $userId, string $message, ?string $link = null): void
    {
        $this->sent[] = ['user_id' => $userId, 'message' => $message, 'link' => $link, 'read' => false];
    }

    /** @return int[] */
    public function recipients(): array
    {
        return array_column($this->sent, 'user_id');
    }
}
