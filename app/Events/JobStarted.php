<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;
use App\Models\User;

/** FR-3.3: accepted → in_progress. */
final class JobStarted extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public User $technician)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->request->customerId(),
            sprintf('%s has started working on "%s".', $this->technician->fullName(), $this->request->title()),
            '/customer/requests/' . $this->request->id()
        )];
    }
}
