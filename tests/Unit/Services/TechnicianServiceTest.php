<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\TechnicianService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryOfferRepository;
use Tests\Fakes\InMemoryServiceRequestRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\TestEvents;

/** FR-3.1–3.4 on in-memory repositories. */
final class TechnicianServiceTest extends TestCase
{
    private InMemoryOfferRepository $offers;
    private InMemoryServiceRequestRepository $requests;
    private InMemoryNotificationRepository $notifications;
    private InMemoryUserRepository $users;
    private TechnicianService $service;
    private User $ahmed;   // verified plumber
    private User $karim;   // unverified plumber
    private User $mahmoud; // verified electrician

    protected function setUp(): void
    {
        $this->offers = new InMemoryOfferRepository();
        $this->requests = new InMemoryServiceRequestRepository($this->offers);
        $this->offers->linkRequests($this->requests);
        $this->notifications = new InMemoryNotificationRepository();
        $this->users = new InMemoryUserRepository();

        $this->ahmed = $this->technician('Ahmed Hassan', 'ahmed@example.com', 1, true);
        $this->karim = $this->technician('Karim Adel', 'karim@example.com', 1, false);
        $this->mahmoud = $this->technician('Mahmoud ElSayed', 'mahmoud@example.com', 2, true);

        $this->service = new TechnicianService($this->users, $this->requests, $this->offers, TestEvents::dispatcher($this->notifications));
    }

    private function technician(string $name, string $email, int $categoryId, bool $verified): User
    {
        return $this->users->addTechnician(
            new User(null, User::ROLE_TECHNICIAN, $name, $email, null, 'x'),
            new TechnicianProfile(0, $categoryId, null, null, 0, null, $verified)
        );
    }

    /** @return array<string, string> */
    private function terms(array $overrides = []): array
    {
        return $overrides + ['price_egp' => '450', 'eta_or_duration' => 'Within 2 hours', 'includes_materials' => '1', 'note' => ' Warranty included '];
    }

    private function ruleError(callable $fn): string
    {
        try {
            $fn();
        } catch (BusinessRuleException $e) {
            return $e->getMessage();
        }
        self::fail('Expected BusinessRuleException');
    }

    // ----- FR-3.1 feed -----

    public function testFeedShowsOpenRequestsInOwnSpecialtyWithAreaFilter(): void
    {
        $maadi = $this->requests->seed(100, RequestStatus::PENDING, null, 1, 500.0, 'Maadi, Cairo');
        $this->requests->seed(100, RequestStatus::PENDING, null, 1, null, 'Giza');
        $this->requests->seed(100, RequestStatus::ACCEPTED, 99, 1);
        $electric = $this->requests->seed(100, RequestStatus::PENDING, null, 2);

        self::assertCount(2, $this->service->feed($this->ahmed));
        self::assertSame([$maadi], array_map(static fn ($r) => $r->id(), $this->service->feed($this->ahmed, 'maadi')));
        self::assertSame([$electric], array_map(static fn ($r) => $r->id(), $this->service->otherSpecialties($this->ahmed)));
    }

    // ----- FR-3.2 offers -----

    public function testSubmitOfferNotifiesCustomerAndShowsInFeed(): void
    {
        $id = $this->requests->seed(100);
        $offer = $this->service->submitOffer($this->ahmed, $id, $this->terms());

        self::assertSame(450.0, $offer->price());
        self::assertTrue($offer->includesMaterials());
        self::assertSame('Warranty included', $offer->note());
        self::assertSame([100], $this->notifications->recipients());
        self::assertStringContainsString('New offer on "Request 1": 450 EGP from Ahmed Hassan.', $this->notifications->sent[0]['message']);
        self::assertSame('pending', $this->service->feed($this->ahmed)[0]->myOfferStatus());
    }

    public function testAcceptBudgetUsesThePostedBudgetNotTheSubmittedPrice(): void
    {
        $withBudget = $this->requests->seed(100, RequestStatus::PENDING, null, 1, 600.0);
        $noBudget = $this->requests->seed(100);

        $offer = $this->service->submitOffer($this->ahmed, $withBudget, ['mode' => 'budget', 'price_egp' => '1', 'eta_or_duration' => 'Today']);
        self::assertSame(600.0, $offer->price());
        self::assertSame(TechnicianService::NO_BUDGET, $this->ruleError(fn () => $this->service->submitOffer($this->ahmed, $noBudget, ['mode' => 'budget', 'eta_or_duration' => 'Today'])));
    }

    public function testServerSideGuardsOnSubmit(): void
    {
        $id = $this->requests->seed(100);
        $closed = $this->requests->seed(100, RequestStatus::ACCEPTED, 99);

        self::assertSame(TechnicianService::NOT_VERIFIED, $this->ruleError(fn () => $this->service->submitOffer($this->karim, $id, $this->terms())));
        self::assertSame(TechnicianService::WRONG_SPECIALTY, $this->ruleError(fn () => $this->service->submitOffer($this->mahmoud, $id, $this->terms())));
        self::assertSame(TechnicianService::REQUEST_CLOSED, $this->ruleError(fn () => $this->service->submitOffer($this->ahmed, $closed, $this->terms())));

        $this->service->submitOffer($this->ahmed, $id, $this->terms());
        self::assertSame(TechnicianService::ALREADY_OFFERED, $this->ruleError(fn () => $this->service->submitOffer($this->ahmed, $id, $this->terms())));

        $this->expectException(HttpException::class);
        $this->service->submitOffer($this->ahmed, 999, $this->terms());
    }

    public function testSuspendedTechnicianIsBlocked(): void
    {
        $suspended = new User($this->ahmed->id(), User::ROLE_TECHNICIAN, 'Ahmed Hassan', 'ahmed@example.com', null, 'x', User::STATUS_SUSPENDED);
        $id = $this->requests->seed(100);

        self::assertSame(TechnicianService::NOT_VERIFIED, $this->ruleError(fn () => $this->service->submitOffer($suspended, $id, $this->terms())));
    }

    public function testOfferValidationMessages(): void
    {
        $id = $this->requests->seed(100);
        try {
            $this->service->submitOffer($this->ahmed, $id, ['price_egp' => '0', 'eta_or_duration' => '', 'note' => str_repeat('x', 301)]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertSame([
                'price_egp' => 'Price must be between 1 and 100000.',
                'eta_or_duration' => 'Arrival time is required.',
                'note' => 'Message must not exceed 300 characters.',
            ], $e->errors());
        }
        self::assertSame([], $this->offers->rows);
    }

    public function testEditWithdrawAndResubmit(): void
    {
        $id = $this->requests->seed(100);
        $offer = $this->service->submitOffer($this->ahmed, $id, $this->terms());
        $oid = (int) $offer->id();

        $updated = $this->service->updateOffer($this->ahmed, $oid, ['price_egp' => '420', 'eta_or_duration' => '1 hour']);
        self::assertSame(420.0, $updated->price());
        self::assertFalse($updated->includesMaterials(), 'Unticked checkbox clears the flag');

        $this->service->withdrawOffer($this->ahmed, $oid);
        self::assertSame(OfferStatus::WITHDRAWN, $this->offers->rows[$oid]['status']);
        self::assertSame(TechnicianService::OFFER_LOCKED, $this->ruleError(fn () => $this->service->updateOffer($this->ahmed, $oid, $this->terms())));

        $again = $this->service->submitOffer($this->ahmed, $id, $this->terms(['price_egp' => '400']));
        self::assertSame($oid, $again->id(), 'Withdrawn offer re-opened, not duplicated');
        self::assertSame(OfferStatus::PENDING, $again->status());
        self::assertSame([100, 100, 100, 100], $this->notifications->recipients());
    }

    public function testCannotTouchOtherTechniciansOffersOrClosedOnes(): void
    {
        $id = $this->requests->seed(100);
        $oid = (int) $this->service->submitOffer($this->ahmed, $id, $this->terms())->id();

        try {
            $this->service->withdrawOffer($this->mahmoud, $oid);
            self::fail('Expected 404');
        } catch (HttpException $e) {
            self::assertSame(404, $e->statusCode());
        }

        $this->offers->accept($id, $oid);
        self::assertSame(TechnicianService::OFFER_LOCKED, $this->ruleError(fn () => $this->service->withdrawOffer($this->ahmed, $oid)));
    }

    // ----- FR-3.3 job progress -----

    public function testStartThenCompleteByAssignedTechnicianOnly(): void
    {
        $id = $this->requests->seed(100, RequestStatus::ACCEPTED, (int) $this->ahmed->id());

        self::assertSame(TechnicianService::CANNOT_COMPLETE, $this->ruleError(fn () => $this->service->completeJob($this->ahmed, $id)));
        try {
            $this->service->startJob($this->mahmoud, $id);
            self::fail('Expected 404 for a technician who is not assigned');
        } catch (HttpException $e) {
            self::assertSame(404, $e->statusCode());
        }

        $this->service->startJob($this->ahmed, $id);
        self::assertSame(RequestStatus::IN_PROGRESS, $this->requests->rows[$id]['status']);
        self::assertSame(TechnicianService::CANNOT_START, $this->ruleError(fn () => $this->service->startJob($this->ahmed, $id)));

        $this->service->completeJob($this->ahmed, $id);
        self::assertSame(RequestStatus::COMPLETED, $this->requests->rows[$id]['status']);
        self::assertSame(1, $this->requests->completedJobs[(int) $this->ahmed->id()]);
        self::assertSame([100, 100], $this->notifications->recipients());
        self::assertStringContainsString('Please rate the service', $this->notifications->sent[1]['message']);
    }

    public function testJobListsSplitActiveAndCompleted(): void
    {
        $tid = (int) $this->ahmed->id();
        $this->requests->seed(100, RequestStatus::ACCEPTED, $tid);
        $this->requests->seed(100, RequestStatus::IN_PROGRESS, $tid);
        $this->requests->seed(100, RequestStatus::COMPLETED, $tid);
        $this->requests->seed(100, RequestStatus::COMPLETED, 999);

        self::assertCount(2, $this->service->activeJobs($this->ahmed));
        self::assertCount(1, $this->service->completedJobs($this->ahmed));
    }
}
