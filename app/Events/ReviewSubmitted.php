<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;

/** FR-2.4: a customer reviewed a completed job (first submission only, not edits). */
final class ReviewSubmitted extends DomainEvent implements NotifiesUsers
{
    public function __construct(public ServiceRequest $request, public int $technicianId, public int $rating)
    {
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->technicianId,
            sprintf('You received a %d-star review for "%s".', $this->rating, $this->request->title()),
            '/technician/reviews'
        )];
    }
}
