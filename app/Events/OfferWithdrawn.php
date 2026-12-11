<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;
use App\Models\User;

/** FR-3.2: a technician withdrew a pending offer. */
final class OfferWithdrawn extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public User $technician)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->request->customerId(),
            sprintf('%s withdrew their offer on "%s".', $this->technician->fullName(), $this->request->title()),
            '/customer/requests/' . $this->request->id()
        )];
    }
}
