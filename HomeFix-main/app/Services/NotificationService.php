<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Models\Notification;
use App\Models\User;
use App\Repositories\NotificationRepositoryInterface;

/**
 * FR-5.1: a user's in-app notifications. Rows are written by NotifyPartiesListener when
 * domain events happen; this service reads them, marks them read and opens their link.
 */
final class NotificationService
{
    public const PAGE_SIZE = 20;

    public function __construct(private NotificationRepositoryInterface $notifications)
    {
    }

    /**
     * One page of the user's history, newest first.
     *
     * @return array{items: Notification[], total: int, unread: int, page: int, pages: int}
     */
    public function page(User $user, int $page = 1): array
    {
        $id = (int) $user->id();
        $total = $this->notifications->countForUser($id);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);

        return [
            'items'  => $this->notifications->pageForUser($id, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
            'total'  => $total,
            'unread' => $this->notifications->unreadCount($id),
            'page'   => $page,
            'pages'  => $pages,
        ];
    }

    public function unreadCount(User $user): int
    {
        return $this->notifications->unreadCount((int) $user->id());
    }

    /** Marks the notification read and returns where to send the user (its link, else home). */
    public function open(User $user, int $id): string
    {
        $notification = $this->notifications->findForUser($id, (int) $user->id()) ?? throw new HttpException(404);
        $this->notifications->markRead($id, (int) $user->id());

        return self::safeLink($notification->link()) ?? '/notifications';
    }

    public function markRead(User $user, int $id): void
    {
        if (!$this->notifications->markRead($id, (int) $user->id())) {
            throw new HttpException(404);
        }
    }

    public function markAllRead(User $user): void
    {
        $this->notifications->markAllRead((int) $user->id());
    }

    /**
     * Only an internal path is followed, so a stored link can never become an open redirect
     * ("//evil.example", "https://…", "javascript:…" are all refused).
     */
    public static function safeLink(?string $link): ?string
    {
        if ($link === null || preg_match('#^/(?![/\\\\])[A-Za-z0-9/_\-.?=&%]*$#', $link) !== 1) {
            return null;
        }
        return $link;
    }
}
