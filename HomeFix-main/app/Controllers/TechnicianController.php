<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Services\AuthService;
use App\Services\TechnicianService;

/** Technician module (FR-3.1–3.4): job feed, offers, active jobs, completed jobs and reviews. */
final class TechnicianController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private AuthService $auth,
        private TechnicianService $technicians
    ) {
        parent::__construct($view, $session);
    }

    public function feed(Request $request): Response
    {
        $user = $this->user();
        $area = trim($request->string('area'));
        if (mb_strlen($area) > 100) {
            $area = mb_substr($area, 0, 100);
        }

        return $this->render('technician/feed', [
            'title'    => 'Available Requests — HomeFix',
            'profile'  => $this->technicians->profile($user),
            'requests' => $this->technicians->feed($user, $area),
            'area'     => $area,
        ]);
    }

    public function other(): Response
    {
        $user = $this->user();

        return $this->render('technician/other', [
            'title'    => 'Other Specialties — HomeFix',
            'profile'  => $this->technicians->profile($user),
            'requests' => $this->technicians->otherSpecialties($user),
        ]);
    }

    public function submitOffer(Request $request): Response
    {
        $offer = $this->technicians->submitOffer($this->user(), $request->intParam('id'), $request->post());

        return $this->redirect('/technician/offers', sprintf('Your offer of %s has been sent to the customer.', egp($offer->price())));
    }

    public function offers(): Response
    {
        $user = $this->user();

        return $this->render('technician/offers', [
            'title'   => 'My Offers — HomeFix',
            'profile' => $this->technicians->profile($user),
            'offers'  => $this->technicians->myOffers($user),
        ]);
    }

    public function updateOffer(Request $request): Response
    {
        $this->technicians->updateOffer($this->user(), $request->intParam('id'), $request->post());

        return $this->redirect('/technician/offers', 'Your offer has been updated.');
    }

    public function withdrawOffer(Request $request): Response
    {
        $this->technicians->withdrawOffer($this->user(), $request->intParam('id'));

        return $this->redirect('/technician/offers', 'Your offer has been withdrawn.');
    }

    public function jobs(): Response
    {
        return $this->render('technician/jobs', [
            'title' => 'Active Jobs — HomeFix',
            'jobs'  => $this->technicians->activeJobs($this->user()),
        ]);
    }

    public function startJob(Request $request): Response
    {
        $id = $request->intParam('id');
        $this->technicians->startJob($this->user(), $id);

        return $this->redirect('/technician/jobs', 'Job #' . $id . ' is now in progress.');
    }

    public function completeJob(Request $request): Response
    {
        $id = $request->intParam('id');
        $this->technicians->completeJob($this->user(), $id);

        return $this->redirect('/technician/reviews', 'Job #' . $id . ' marked as completed. The customer has been asked to rate your work.');
    }

    public function reviews(): Response
    {
        $user = $this->user();

        return $this->render('technician/reviews', [
            'title'   => 'Completed Jobs & Reviews — HomeFix',
            'profile' => $this->technicians->profile($user),
            'jobs'    => $this->technicians->completedJobs($user),
        ]);
    }

    private function user(): User
    {
        return $this->auth->user() ?? throw new \LogicException('Technician page reached without a signed-in user.');
    }
}
