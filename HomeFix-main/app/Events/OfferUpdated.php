<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;
use App\Models\User;

/** FR-3.2: a technician changed a pending offer; the customer sees the new price. */
final class OfferUpdated extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public User $technician, public float $price)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->request->customerId(),
            sprintf('%s updated their offer on "%s": now %s.', $this->technician->fullName(), $this->request->title(), egp($this->price)),
            '/customer/requests/' . $this->request->id()
        )];
    }
}
