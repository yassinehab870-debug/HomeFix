<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use App\Services\AuthService;
use App\Services\UserService;

/** Every role edits its own profile and password (FR-1.7). */
final class ProfileController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private UserService $users,
        private UserRepositoryInterface $repository
    ) {
        parent::__construct($view, $session);
    }

    public function edit(): Response
    {
        $user = $this->user();
        $id = (int) $user->id();

        return $this->render('profile/edit', [
            'title'      => 'My Profile — HomeFix',
            'user'       => $user,
            'customer'   => $user->roleId() === User::ROLE_CUSTOMER ? $this->repository->customerProfile($id) : null,
            'technician' => $user->roleId() === User::ROLE_TECHNICIAN ? $this->repository->technicianProfile($id) : null,
        ]);
    }

    public function update(Request $request): Response
    {
        $this->users->updateProfile($this->user(), $request->post());

        return $this->redirect('/profile', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request): Response
    {
        $this->users->changePassword($this->user(), $request->post());

        return $this->redirect('/profile', 'Your password has been changed.');
    }

    private function user(): User
    {
        return $this->auth->user() ?? throw new \LogicException('Profile reached without a signed-in user.');
    }
}
