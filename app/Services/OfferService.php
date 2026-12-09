<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Repositories\NotificationRepositoryInterface;
use App\Repositories\OfferRepositoryInterface;
use App\Sorting\OfferSorter;

/** Customer side of offers: list with a chosen sort strategy, accept one (FR-2.3). */
final class OfferService
{
    public const REQUEST_CLOSED = 'This request is no longer open for offers.';
    public const OFFER_UNAVAILABLE = 'This offer is no longer available.';
    public const TECHNICIAN_UNAVAILABLE = 'This technician cannot take new jobs at the moment. Please choose another offer.';

    public function __construct(
        private OfferRepositoryInterface $offers,
        private RequestService $requests,
        private NotificationRepositoryInterface $notifications,
        private OfferSorter $sorter
    ) {
    }

    public function sorter(): OfferSorter
    {
        return $this->sorter;
    }

    /** @return Offer[] */
    public function forRequest(ServiceRequest $request, ?string $sort = null): array
    {
        return $this->sorter->sort($this->offers->forRequest((int) $request->id()), $sort);
    }

    public function accept(User $customer, int $requestId, int $offerId): Offer
    {
        $request = $this->requests->findOwned($customer, $requestId);
        if ($request->status() !== 'pending') {
            throw new BusinessRuleException(self::REQUEST_CLOSED);
        }
        $offer = $this->offers->findById($offerId);
        if ($offer === null || $offer->requestId() !== $requestId || !$offer->isPending()) {
            throw new BusinessRuleException(self::OFFER_UNAVAILABLE);
        }
        if (!$offer->technicianIsActive() || !$offer->technicianVerified()) {
            throw new BusinessRuleException(self::TECHNICIAN_UNAVAILABLE);
        }

        $result = $this->offers->accept($requestId, $offerId);
        if ($result === null) {
            // Another accept, a cancel or a suspension happened in between.
            throw new BusinessRuleException(self::REQUEST_CLOSED);
        }

        $title = $request->title();
        $this->notifications->create(
            $result['technician_id'],
            sprintf('Your offer on "%s" was accepted for %s EGP. The customer\'s contact details are now on the job page.', $title, number_format($result['price'])),
            '/technician/jobs'
        );
        foreach ($result['rejected_technicians'] as $technicianId) {
            $this->notifications->create($technicianId, sprintf('The customer chose another offer for "%s".', $title), '/technician/offers');
        }
        return $offer;
    }
}
