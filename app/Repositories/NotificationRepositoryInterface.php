<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Notification;

interface NotificationRepositoryInterface
{
    /** @return Notification[] newest first */
    public function latestForUser(int $userId, int $limit = 10): array;

    /** @return Notification[] newest first, one page of the full history */
    public function pageForUser(int $userId, int $limit, int $offset): array;

    public function countForUser(int $userId): int;

    /** The notification if it belongs to the user, else null (no hint other ids exist). */
    public function findForUser(int $id, int $userId): ?Notification;

    public function unreadCount(int $userId): int;

    /** Marks one notification read; false when it does not belong to the user. */
    public function markRead(int $id, int $userId): bool;

    public function markAllRead(int $userId): void;

    public function create(int $userId, string $message, ?string $link = null): void;
}
