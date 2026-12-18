<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Notification;

final class NotificationRepository extends Repository implements NotificationRepositoryInterface
{
    public function latestForUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));
        return array_map(
            static fn (array $row): Notification => Notification::fromRow($row),
            $this->fetchAll(
                "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit}",
                [$userId]
            )
        );
    }

    public function pageForUser(int $userId, int $limit, int $offset): array
    {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);
        return array_map(
            static fn (array $row): Notification => Notification::fromRow($row),
            $this->fetchAll(
                "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}",
                [$userId]
            )
        );
    }

    public function countForUser(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$userId]);
    }

    public function findForUser(int $id, int $userId): ?Notification
    {
        $row = $this->fetchOne('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        return $row === null ? null : Notification::fromRow($row);
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public function markRead(int $id, int $userId): bool
    {
        $exists = (int) $this->scalar('SELECT COUNT(*) FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        if ($exists === 0) {
            return false;
        }
        $this->execute('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
        return true;
    }

    public function markAllRead(int $userId): void
    {
        $this->execute('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public function create(int $userId, string $message, ?string $link = null): void
    {
        $this->execute('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)', [$userId, $message, $link]);
    }
}
