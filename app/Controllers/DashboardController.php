<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepositoryInterface;
use App\Services\AuditService;
use App\Services\AuthService;

/**
 * Role dashboards: welcome banner and live counters. The working sections (requests,
 * offers, jobs, moderation) are separate pages reached through the dynamic menu.
 */
final class DashboardController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private StatsRepository $stats,
        private UserRepositoryInterface $users,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function customer(): Response
    {
        $user = $this->user();

        return $this->render('dashboard/customer', [
            'title' => 'Customer Dashboard — HomeFix',
            'user'  => $user,
            'stats' => $this->stats->forCustomer((int) $user->id()),
        ]);
    }

    public function technician(): Response
    {
        $user = $this->user();
        $profile = $this->users->technicianProfile((int) $user->id());

        return $this->render('dashboard/technician', [
            'title'   => 'Technician Dashboard — HomeFix',
            'user'    => $user,
            'profile' => $profile,
            'stats'   => $this->stats->forTechnician((int) $user->id(), $profile?->categoryId() ?? 0),
        ]);
    }

    public function admin(): Response
    {
        return $this->render('dashboard/admin', [
            'title'    => 'Admin Dashboard — HomeFix',
            'user'     => $this->user(),
            'stats'    => $this->stats->forAdmin(),
            'activity' => $this->audit->latest(null, 6),
        ]);
    }

    /** Routes are behind "auth", so a user is always present here. */
    private function user(): User
    {
        return $this->auth->user() ?? throw new \LogicException('Dashboard reached without a signed-in user.');
    }
}
