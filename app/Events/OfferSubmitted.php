<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\User;

/** FR-3.2: a technician sent an offer; the customer is told. */
final class OfferSubmitted extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public Offer $offer, public User $technician)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->request->customerId(),
            sprintf('New offer on "%s": %s from %s.', $this->request->title(), egp($this->offer->price()), $this->technician->fullName()),
            '/customer/requests/' . $this->request->id()
        )];
    }
}
