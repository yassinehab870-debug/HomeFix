<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\RedirectResponse;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\AuthenticationException;
use App\Services\AuthService;

/** Login for the three portals and logout (FR-1.3, 1.5, 1.6). */
final class AuthController extends Controller
{
    /** Portal texts, kept from the Phase 1 login pages. */
    private const PORTALS = [
        'customer' => [
            'badge'       => 'Customer Portal',
            'title'       => 'Welcome Back',
            'subtitle'    => 'Sign in to request and manage your home repairs',
            'footer'      => "Don't have an account?",
            'signup'      => 'Create Customer Account',
            'back'        => ['/select-role', 'Switch User Type'],
        ],
        'technician' => [
            'badge'       => 'Technician Portal',
            'title'       => 'Technician Login',
            'subtitle'    => 'Sign in to browse available jobs and manage your requests',
            'footer'      => 'Are you a new specialist?',
            'signup'      => 'Join as Technician',
            'back'        => ['/select-role', 'Switch User Type'],
        ],
        'admin' => [
            'badge'       => 'Administration Portal',
            'title'       => 'Admin Access',
            'subtitle'    => 'Sign in to manage platform operations, technicians, and requests',
            'footer'      => null,
            'signup'      => null,
            'back'        => ['/', 'Back to Home'],
        ],
    ];

    public function __construct(View $view, Session $session, private AuthService $auth)
    {
        parent::__construct($view, $session);
    }

    public function showLogin(Request $request): Response
    {
        $role = (string) $request->param('role');

        return $this->render('auth/login', [
            'title'  => ucfirst($role) . ' Login — HomeFix',
            'role'   => $role,
            'portal' => self::PORTALS[$role],
        ], 'auth');
    }

    public function login(Request $request): Response
    {
        $role = (string) $request->param('role');

        try {
            $user = $this->auth->attempt($role, $request->string('email'), (string) $request->input('password', ''), $request->ip());
        } catch (AuthenticationException $e) {
            $this->session->flash('old', ['email' => $request->string('email')]);
            return $this->redirect('/' . $role . '/login', null, $e->getMessage());
        }

        return new RedirectResponse($user->homePath());
    }

    public function logout(Request $request): Response
    {
        $role = $this->auth->user()?->role();
        $this->auth->logout();

        return new RedirectResponse($role === null ? '/select-role' : '/' . $role . '/login');
    }
}
