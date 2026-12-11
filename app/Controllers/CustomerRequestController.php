<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\Urgency;
use App\Models\User;
use App\Repositories\CategoryRepositoryInterface;
use App\Repositories\ReviewRepositoryInterface;
use App\Services\AuthService;
use App\Services\OfferService;
use App\Services\RequestService;
use App\Services\ReviewService;
use App\Services\UploadService;

/** Customer module (FR-2.1–2.5): request history, create/edit, detail with offers, accept, cancel, review. */
final class CustomerRequestController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private RequestService $requests,
        private OfferService $offers,
        private ReviewService $reviews,
        private ReviewRepositoryInterface $reviewRepository,
        private CategoryRepositoryInterface $categories
    ) {
        parent::__construct($view, $session);
    }

    public function index(): Response
    {
        return $this->render('customer/requests/index', [
            'title'    => 'My Service Requests — HomeFix',
            'requests' => $this->requests->history($this->user()),
        ]);
    }

    /** GET /customer/requests/new[?category=id] — the landing page cards preselect a category. */
    public function create(Request $request): Response
    {
        return $this->render('customer/requests/form', $this->formData(null) + [
            'title'       => 'New Service Request — HomeFix',
            'preselected' => $this->categories->findActive((int) $request->query('category', 0))?->id() ?? 0,
        ]);
    }

    public function store(Request $request): Response
    {
        $created = $this->requests->create($this->user(), $request->post(), $request->files());

        return $this->redirect(
            '/customer/requests/' . $created->id(),
            'Your service request has been submitted successfully! Certified technicians will review it shortly.'
        );
    }

    public function show(Request $request): Response
    {
        $serviceRequest = $this->requests->findOwned($this->user(), $request->intParam('id'));
        $sort = $this->offers->sorter()->strategy((string) $request->query('sort', ''))->key();

        return $this->render('customer/requests/show', [
            'title'       => '#' . $serviceRequest->id() . ' ' . $serviceRequest->title() . ' — HomeFix',
            'request'     => $serviceRequest,
            'offers'      => $this->offers->forRequest($serviceRequest, $sort),
            'sort'        => $sort,
            'sortOptions' => $this->offers->sorter()->options(),
            'review'      => $this->reviewRepository->findByRequest((int) $serviceRequest->id()),
        ]);
    }

    public function edit(Request $request): Response
    {
        $serviceRequest = $this->requests->findOwned($this->user(), $request->intParam('id'));
        if (!$serviceRequest->isEditable()) {
            return $this->redirect('/customer/requests/' . $serviceRequest->id(), null, RequestService::NOT_EDITABLE);
        }

        return $this->render('customer/requests/form', $this->formData($serviceRequest) + [
            'title' => 'Edit Request #' . $serviceRequest->id() . ' — HomeFix',
        ]);
    }

    public function update(Request $request): Response
    {
        $id = $request->intParam('id');
        $this->requests->update($this->user(), $id, $request->post(), $request->files());

        return $this->redirect('/customer/requests/' . $id, 'Your request has been updated.');
    }

    public function cancel(Request $request): Response
    {
        $id = $request->intParam('id');
        $this->requests->cancel($this->user(), $id, $request->string('cancel_reason'));

        return $this->redirect('/customer/requests/' . $id, 'Request #' . $id . ' has been cancelled.');
    }

    public function acceptOffer(Request $request): Response
    {
        $id = $request->intParam('id');
        $offer = $this->offers->accept($this->user(), $id, $request->intParam('offer'));

        return $this->redirect(
            '/customer/requests/' . $id,
            sprintf('Offer accepted! %s has been assigned to your job for %s.', $offer->technicianName(), egp($offer->price()))
        );
    }

    public function review(Request $request): Response
    {
        $id = $request->intParam('id');
        $created = $this->reviews->submit($this->user(), $id, $request->post());

        return $this->redirect('/customer/requests/' . $id, $created ? 'Thank you for your review!' : 'Your review has been updated.');
    }

    /** @return array<string, mixed> */
    private function formData(?\App\Models\ServiceRequest $serviceRequest): array
    {
        return [
            'request'    => $serviceRequest,
            'categories' => $this->categories->allActive(),
            'urgencies'  => Urgency::ALL,
            'maxPhotos'  => UploadService::MAX_FILES,
        ];
    }

    private function user(): User
    {
        return $this->auth->user() ?? throw new \LogicException('Customer page reached without a signed-in user.');
    }
}
