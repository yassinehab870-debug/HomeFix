<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\NotificationRepositoryInterface;
use App\Services\AuthService;

final class NotificationController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private NotificationRepositoryInterface $notifications
    ) {
        parent::__construct($view, $session);
    }

    public function read(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user === null || !$this->notifications->markRead((int) $request->intParam('id'), (int) $user->id())) {
            throw new HttpException(404);
        }

        return $this->back($request, $user->homePath());
    }

    public function readAll(Request $request): Response
    {
        $user = $this->auth->user() ?? throw new HttpException(403);
        $this->notifications->markAllRead((int) $user->id());

        return $this->back($request, $user->homePath());
    }
}
