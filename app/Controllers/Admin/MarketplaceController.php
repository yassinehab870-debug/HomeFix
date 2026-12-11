<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\RequestStatus;
use App\Services\AuthService;
use App\Services\ModerationService;

/** FR-4.5: monitor and cancel requests, hide and restore reviews. */
final class MarketplaceController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private ModerationService $moderation)
    {
        parent::__construct($view, $session, $auth);
    }

    public function requests(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $status = in_array($status, RequestStatus::ALL, true) ? $status : '';

        return $this->render('admin/requests', [
            'title'    => 'Service Requests — HomeFix Admin',
            'requests' => $this->moderation->requests($status === '' ? null : $status),
            'status'   => $status,
        ]);
    }

    public function cancelRequest(Request $request): Response
    {
        $cancelled = $this->moderation->cancelRequest($this->admin(), $request->intParam('id'), $request->post());

        return $this->back($request, '/admin/requests', sprintf('Request #%d "%s" was cancelled. The customer and technicians have been notified.', (int) $cancelled->id(), $cancelled->title()));
    }

    public function reviews(): Response
    {
        return $this->render('admin/reviews', [
            'title'   => 'Reviews — HomeFix Admin',
            'reviews' => $this->moderation->reviews(),
        ]);
    }

    public function hideReview(Request $request): Response
    {
        $review = $this->moderation->hideReview($this->admin(), $request->intParam('id'), $request->post());

        return $this->back($request, '/admin/reviews', sprintf('Review #%d is now hidden from public lists. It still counts in the rating.', (int) $review->id()));
    }

    public function restoreReview(Request $request): Response
    {
        $review = $this->moderation->restoreReview($this->admin(), $request->intParam('id'));

        return $this->back($request, '/admin/reviews', sprintf('Review #%d is visible again.', (int) $review->id()));
    }
}
