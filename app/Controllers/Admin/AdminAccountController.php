<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\UserService;

/** FR-1.12 / FR-4.3: administrator accounts. Only a signed-in admin can add another. */
final class AdminAccountController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private UserService $users)
    {
        parent::__construct($view, $session, $auth);
    }

    public function index(): Response
    {
        return $this->render('admin/admins', [
            'title'  => 'Administrators — HomeFix Admin',
            'admins' => $this->users->admins(),
            'me'     => $this->admin(),
        ]);
    }

    public function create(): Response
    {
        return $this->render('admin/admins-create', [
            'title'    => 'Create Admin Account — HomeFix',
            'authUser' => $this->admin(),
        ], 'auth');
    }

    public function store(Request $request): Response
    {
        $admin = $this->users->createAdmin($this->admin(), $request->post());

        return $this->redirect('/admin/admins', sprintf('Admin account for %s created.', $admin->email()));
    }
}
