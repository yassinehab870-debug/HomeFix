<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\Validator;
use App\Domain\RequestStatus;
use App\Events\EventDispatcher;
use App\Events\JobCompleted;
use App\Events\JobStarted;
use App\Events\OfferSubmitted;
use App\Events\OfferUpdated;
use App\Events\OfferWithdrawn;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\OfferRepositoryInterface;
use App\Repositories\ServiceRequestRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use App\Support\Text;

/**
 * Technician module (FR-3.1–3.4): job feed, offers (send, accept budget, edit, withdraw)
 * and job progress (start, complete). Every rule is enforced here, not only hidden in the UI.
 */
final class TechnicianService
{
    public const NOT_VERIFIED = 'Your account is waiting for administrator verification. You can send offers once it is approved.';
    public const REQUEST_CLOSED = 'This request is no longer accepting offers.';
    public const WRONG_SPECIALTY = 'You can only send offers on requests in your registered specialty.';
    public const ALREADY_OFFERED = 'You have already sent an offer on this request. You can change it from My Offers.';
    public const NO_BUDGET = 'This request has no posted budget. Please propose your own price instead.';
    public const OFFER_LOCKED = 'This offer can no longer be changed because the request is closed.';
    public const CANNOT_START = 'This job cannot be started from its current status.';
    public const CANNOT_COMPLETE = 'Only a job in progress can be marked as completed.';

    public function __construct(
        private UserRepositoryInterface $users,
        private ServiceRequestRepositoryInterface $requests,
        private OfferRepositoryInterface $offers,
        private EventDispatcher $events
    ) {
    }

    public function profile(User $technician): TechnicianProfile
    {
        return $this->users->technicianProfile((int) $technician->id())
            ?? throw new \LogicException('Technician account without a technician profile.');
    }

    /** @return ServiceRequest[] FR-3.1 */
    public function feed(User $technician, ?string $area = null): array
    {
        return $this->requests->openForTechnician(
            $this->profile($technician)->categoryId(),
            (int) $technician->id(),
            $area
        );
    }

    /** @return ServiceRequest[] */
    public function otherSpecialties(User $technician): array
    {
        return $this->requests->openOutsideCategory($this->profile($technician)->categoryId());
    }

    /** @return Offer[] */
    public function myOffers(User $technician): array
    {
        return $this->offers->forTechnician((int) $technician->id());
    }

    /** @return ServiceRequest[] accepted or in progress */
    public function activeJobs(User $technician): array
    {
        return $this->requests->jobsForTechnician(
            (int) $technician->id(),
            [RequestStatus::ACCEPTED, RequestStatus::IN_PROGRESS]
        );
    }

    /** @return ServiceRequest[] with review fields */
    public function completedJobs(User $technician): array
    {
        return $this->requests->jobsForTechnician((int) $technician->id(), [RequestStatus::COMPLETED]);
    }

    /**
     * FR-3.2 send an offer. mode=budget accepts the customer's posted budget as the price.
     *
     * @param array<string, mixed> $input price_egp, eta_or_duration, includes_materials, note, mode
     */
    public function submitOffer(User $technician, int $requestId, array $input): Offer
    {
        $request = $this->requestOpenForOffer($technician, $requestId);
        if (($input['mode'] ?? '') === 'budget') {
            $input['price_egp'] = self::postedBudget($request);
        }
        $this->validate($input);

        $offer = $this->offers->submit(new Offer(
            null,
            $requestId,
            (int) $technician->id(),
            round((float) $input['price_egp'], 2),
            trim((string) $input['eta_or_duration']),
            self::checked($input['includes_materials'] ?? null),
            Text::nullable($input['note'] ?? null)
        ));

        $this->events->dispatch(new OfferSubmitted($request, $offer, $technician));
        return $offer;
    }

    /** @param array<string, mixed> $input */
    public function updateOffer(User $technician, int $offerId, array $input): Offer
    {
        $this->requireVerified($technician);
        $offer = $this->ownOffer($technician, $offerId);
        if (!$offer->isEditable()) {
            throw new BusinessRuleException(self::OFFER_LOCKED);
        }
        $this->validate($input);

        $price = round((float) $input['price_egp'], 2);
        $updated = $this->offers->updateTerms(
            $offerId,
            (int) $technician->id(),
            $price,
            trim((string) $input['eta_or_duration']),
            self::checked($input['includes_materials'] ?? null),
            Text::nullable($input['note'] ?? null)
        );
        if (!$updated) {
            throw new BusinessRuleException(self::OFFER_LOCKED);
        }

        $request = $this->requests->findById($offer->requestId());
        if ($request !== null) {
            $this->events->dispatch(new OfferUpdated($request, $technician, $price));
        }
        return $this->offers->findById($offerId) ?? $offer;
    }

    public function withdrawOffer(User $technician, int $offerId): void
    {
        $offer = $this->ownOffer($technician, $offerId);
        if (!$offer->isEditable() || !$this->offers->withdraw($offerId, (int) $technician->id())) {
            throw new BusinessRuleException(self::OFFER_LOCKED);
        }
        $request = $this->requests->findById($offer->requestId());
        if ($request !== null) {
            $this->events->dispatch(new OfferWithdrawn($request, $technician));
        }
    }

    /** FR-3.3 accepted → in_progress. */
    public function startJob(User $technician, int $requestId): void
    {
        $request = $this->assignedJob($technician, $requestId);
        $technicianId = (int) $technician->id();
        if ($request->status() !== RequestStatus::ACCEPTED || !$this->requests->startJob($requestId, $technicianId)) {
            throw new BusinessRuleException(self::CANNOT_START);
        }
        $this->events->dispatch(new JobStarted($request, $technician));
    }

    /** FR-3.3 in_progress → completed; the customer is invited to review. */
    public function completeJob(User $technician, int $requestId): void
    {
        $request = $this->assignedJob($technician, $requestId);
        $technicianId = (int) $technician->id();
        if ($request->status() !== RequestStatus::IN_PROGRESS || !$this->requests->completeJob($requestId, $technicianId)) {
            throw new BusinessRuleException(self::CANNOT_COMPLETE);
        }
        $this->events->dispatch(new JobCompleted($request, $technician));
    }

    /**
     * The request a technician may quote on: open, in the technician's own specialty, and with
     * no pending offer from this technician yet.
     */
    private function requestOpenForOffer(User $technician, int $requestId): ServiceRequest
    {
        $profile = $this->requireVerified($technician);
        $request = $this->requests->findById($requestId) ?? throw new HttpException(404);
        if ($request->status() !== RequestStatus::PENDING) {
            throw new BusinessRuleException(self::REQUEST_CLOSED);
        }
        if ($request->categoryId() !== $profile->categoryId()) {
            throw new BusinessRuleException(self::WRONG_SPECIALTY);
        }
        $existing = $this->offers->findForTechnician($requestId, (int) $technician->id());
        if ($existing !== null && $existing->isPending()) {
            throw new BusinessRuleException(self::ALREADY_OFFERED);
        }
        return $request;
    }

    /** "Accept the customer's budget": the posted budget becomes the offer price. */
    private static function postedBudget(ServiceRequest $request): string
    {
        if ($request->budget() === null || $request->budget() < 1) {
            throw new BusinessRuleException(self::NO_BUDGET);
        }
        return (string) $request->budget();
    }

    private function requireVerified(User $technician): TechnicianProfile
    {
        $profile = $this->profile($technician);
        if (!$profile->isVerified() || !$technician->isActive()) {
            throw new BusinessRuleException(self::NOT_VERIFIED);
        }
        return $profile;
    }

    private function ownOffer(User $technician, int $offerId): Offer
    {
        $offer = $this->offers->findById($offerId);
        if ($offer === null || $offer->technicianId() !== (int) $technician->id()) {
            throw new HttpException(404);
        }
        return $offer;
    }

    private function assignedJob(User $technician, int $requestId): ServiceRequest
    {
        $request = $this->requests->findById($requestId);
        if ($request === null || !$request->isAssignedTo((int) $technician->id())) {
            throw new HttpException(404);
        }
        return $request;
    }

    /** @param array<string, mixed> $input */
    private function validate(array $input): void
    {
        Validator::make($input, [
            'price_egp'       => 'required|numeric|between:1,100000',
            'eta_or_duration' => 'required|max_length:100',
            'note'            => 'nullable|max_length:300',
        ], [
            'price_egp'       => 'Price',
            'eta_or_duration' => 'Arrival time',
            'note'            => 'Message',
        ])->throwIfFailed();
    }

    private static function checked(mixed $value): bool
    {
        return in_array($value, ['1', 'on', 'yes', 'true', true, 1], true);
    }

}
