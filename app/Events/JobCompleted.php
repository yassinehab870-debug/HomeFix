<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;
use App\Models\User;

/** FR-3.3: in_progress → completed; the customer is invited to review. */
final class JobCompleted extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public User $technician)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->request->customerId(),
            sprintf('%s marked "%s" as completed. Please rate the service.', $this->technician->fullName(), $this->request->title()),
            '/customer/requests/' . $this->request->id()
        )];
    }
}
