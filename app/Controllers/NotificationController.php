<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Services\AuthService;
use App\Services\NotificationService;

/** FR-5.1: notification history, open (mark read + follow link), mark read, unread count. */
final class NotificationController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private NotificationService $notifications
    ) {
        parent::__construct($view, $session);
    }

    /** GET /notifications */
    public function index(Request $request): Response
    {
        $page = $this->notifications->page($this->user(), max(1, (int) $request->query('page', 1)));

        return $this->render('notifications/index', ['title' => 'HomeFix — Notifications'] + $page);
    }

    /** POST /notifications/{id}/open */
    public function open(Request $request): Response
    {
        return $this->redirect($this->notifications->open($this->user(), $request->intParam('id')));
    }

    /** POST /notifications/{id}/read */
    public function read(Request $request): Response
    {
        $user = $this->user();
        $this->notifications->markRead($user, $request->intParam('id'));

        return $this->back($request, $user->homePath());
    }

    /** POST /notifications/read-all */
    public function readAll(Request $request): Response
    {
        $user = $this->user();
        $this->notifications->markAllRead($user);

        return $this->back($request, $user->homePath());
    }

    /** GET /notifications/unread-count — polled by js/app.js to keep the bell badge live. */
    public function unreadCount(Request $request): Response
    {
        return Response::json(['unread' => $this->notifications->unreadCount($this->user())])
            ->withHeader('Cache-Control', 'no-store');
    }

    private function user(): User
    {
        return $this->auth->user() ?? throw new HttpException(403);
    }
}
