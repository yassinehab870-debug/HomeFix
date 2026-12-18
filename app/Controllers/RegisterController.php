<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\CategoryRepositoryInterface;
use App\Services\UserService;

/** Customer and technician self-registration (FR-1.1, FR-1.2). */
final class RegisterController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private UserService $users,
        private CategoryRepositoryInterface $categories
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $role = (string) $request->param('role');

        return $this->render('auth/signup-' . $role, [
            'title'      => ucfirst($role) . ' Sign Up — HomeFix',
            'categories' => $role === 'technician' ? $this->categories->allActive() : [],
        ], 'auth');
    }

    public function store(Request $request): Response
    {
        if ($request->param('role') === 'technician') {
            $this->users->registerTechnician($request->post(), $request->files());
            return $this->redirect(
                '/technician/login',
                'Technician account created! Your account will be reviewed by an admin before you can submit offers.'
            );
        }

        $this->users->registerCustomer($request->post());
        return $this->redirect('/customer/login', 'Account created successfully! You can now sign in.');
    }
}
