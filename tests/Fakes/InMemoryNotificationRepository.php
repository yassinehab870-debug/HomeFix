<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Notification;
use App\Repositories\NotificationRepositoryInterface;

final class InMemoryNotificationRepository implements NotificationRepositoryInterface
{
    /** @var array<int, array{id: int, user_id: int, message: string, link: ?string, read: bool}> in insert order */
    public array $sent = [];

    private int $nextId = 1;

    public function latestForUser(int $userId, int $limit = 10): array
    {
        return $this->pageForUser($userId, $limit, 0);
    }

    public function pageForUser(int $userId, int $limit, int $offset): array
    {
        $rows = array_reverse(array_values(array_filter($this->sent, static fn (array $n): bool => $n['user_id'] === $userId)));
        return array_map(fn (array $n): Notification => $this->toModel($n), array_slice($rows, $offset, $limit));
    }

    public function countForUser(int $userId): int
    {
        return count(array_filter($this->sent, static fn (array $n): bool => $n['user_id'] === $userId));
    }

    public function findForUser(int $id, int $userId): ?Notification
    {
        foreach ($this->sent as $n) {
            if ($n['id'] === $id && $n['user_id'] === $userId) {
                return $this->toModel($n);
            }
        }
        return null;
    }

    public function unreadCount(int $userId): int
    {
        return count(array_filter($this->sent, static fn (array $n): bool => $n['user_id'] === $userId && !$n['read']));
    }

    public function markRead(int $id, int $userId): bool
    {
        foreach ($this->sent as $i => $n) {
            if ($n['id'] === $id && $n['user_id'] === $userId) {
                $this->sent[$i]['read'] = true;
                return true;
            }
        }
        return false;
    }

    public function markAllRead(int $userId): void
    {
        foreach ($this->sent as $i => $n) {
            if ($n['user_id'] === $userId) {
                $this->sent[$i]['read'] = true;
            }
        }
    }

    public function create(int $userId, string $message, ?string $link = null): void
    {
        $this->sent[] = ['id' => $this->nextId++, 'user_id' => $userId, 'message' => $message, 'link' => $link, 'read' => false];
    }

    /** @return int[] */
    public function recipients(): array
    {
        return array_column($this->sent, 'user_id');
    }

    /** @param array{id: int, user_id: int, message: string, link: ?string, read: bool} $n */
    private function toModel(array $n): Notification
    {
        return new Notification($n['id'], $n['user_id'], $n['message'], $n['link'], $n['read'], '2026-12-11 10:00:00');
    }
}
