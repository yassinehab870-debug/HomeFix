<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\UserService;

/** FR-1.12: only a signed-in admin can create another admin account. */
final class AdminAccountController extends Controller
{
    public function __construct(View $view, Session $session, private UserService $users, private AuthService $auth)
    {
        parent::__construct($view, $session);
    }

    public function create(): Response
    {
        return $this->render('admin/admins-create', [
            'title'    => 'Create Admin Account — HomeFix',
            'authUser' => $this->auth->user(),
        ], 'auth');
    }

    public function store(Request $request): Response
    {
        $admin = $this->users->createAdmin($request->post());

        return $this->redirect('/admin/admins/new', sprintf('Admin account for %s created.', $admin->email()));
    }
}
