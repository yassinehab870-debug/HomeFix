<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Repositories\NotificationRepositoryInterface;

/**
 * View composer for layouts/dashboard: supplies the signed-in user, the dynamic menu for
 * their role and their notifications to every dashboard page.
 */
final class DashboardComposer
{
    public function __construct(
        private AuthService $auth,
        private MenuService $menu,
        private NotificationRepositoryInterface $notifications,
        private Request $request
    ) {
    }

    /** @return array<string, mixed> */
    public function compose(): array
    {
        $user = $this->auth->user();
        if ($user === null) {
            return ['authUser' => null, 'menu' => [], 'notifications' => [], 'unreadCount' => 0];
        }

        $id = (int) $user->id();

        return [
            'authUser'      => $user,
            'menu'          => $this->menu->forRole($user->roleId(), $this->request->path()),
            'notifications' => $this->notifications->latestForUser($id, 10),
            'unreadCount'   => $this->notifications->unreadCount($id),
        ];
    }
}
