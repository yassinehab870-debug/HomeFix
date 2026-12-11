<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Category;
use App\Repositories\CategoryRepositoryInterface;
use App\Repositories\StatsRepository;
use App\Services\AuthService;

/**
 * Public pages: landing page and portal (role) selection.
 */
final class HomeController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private CategoryRepositoryInterface $categories,
        private StatsRepository $stats,
        private AuthService $auth
    ) {
        parent::__construct($view, $session);
    }

    /** GET / — service cards and hero figures come from the database (Checkpoint 7). */
    public function index(Request $request): Response
    {
        $categories = array_values(array_filter(
            $this->categories->allWithCounts(),
            static fn (Category $category): bool => $category->isActive()
        ));
        // Phase 1 order (oldest category first); "popular" = most requested.
        usort($categories, static fn (Category $a, Category $b): int => $a->id() <=> $b->id());
        $popular = $categories;
        usort(
            $popular,
            static fn (Category $a, Category $b): int
                => [$b->requestCount(), $a->id()] <=> [$a->requestCount(), $b->id()]
        );

        return $this->render('home/index', [
            'title'      => 'HomeFix — Find Trusted Professionals for Every Home Repair',
            'categories' => $categories,
            'popular'    => array_slice($popular, 0, 5),
            'stats'      => $this->stats->forPublic(),
            // Technicians and admins cannot open customer pages: their cards link home instead.
            'staffHome'  => ($user = $this->auth->user()) !== null && $user->role() !== 'customer' ? $user->homePath() : null,
        ], 'public');
    }

    /** GET /select-role */
    public function selectRole(Request $request): Response
    {
        return $this->render('home/select-role', [
            'title' => 'HomeFix — Select User Type',
        ], 'auth');
    }
}
