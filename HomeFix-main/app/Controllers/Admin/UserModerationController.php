<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\ModerationService;

/** FR-4.2 technician verification and FR-4.3 account suspension. */
final class UserModerationController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private ModerationService $moderation)
    {
        parent::__construct($view, $session, $auth);
    }

    public function technicians(): Response
    {
        return $this->render('admin/technicians', [
            'title'       => 'Technicians — HomeFix Admin',
            'technicians' => $this->moderation->technicians(),
        ]);
    }

    public function customers(): Response
    {
        return $this->render('admin/customers', [
            'title'     => 'Customers — HomeFix Admin',
            'customers' => $this->moderation->customers(),
        ]);
    }

    public function verify(Request $request): Response
    {
        $technician = $this->moderation->verifyTechnician($this->admin(), $request->intParam('id'));

        return $this->back($request, '/admin/technicians', sprintf('%s is now verified and can send offers.', $technician->fullName()));
    }

    public function revoke(Request $request): Response
    {
        $technician = $this->moderation->revokeTechnician($this->admin(), $request->intParam('id'), $request->post());

        return $this->back($request, '/admin/technicians', sprintf('Verification revoked for %s.', $technician->fullName()));
    }

    public function suspend(Request $request): Response
    {
        $user = $this->moderation->suspendUser($this->admin(), $request->intParam('id'), $request->post());

        return $this->back($request, '/admin/dashboard', sprintf('%s has been suspended and will be signed out.', $user->fullName()));
    }

    public function reactivate(Request $request): Response
    {
        $user = $this->moderation->reactivateUser($this->admin(), $request->intParam('id'));

        return $this->back($request, '/admin/dashboard', sprintf('%s has been reactivated.', $user->fullName()));
    }
}
