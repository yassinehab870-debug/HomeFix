<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;

/** FR-2.3: the customer accepted one offer; the other pending offers were rejected. */
final class OfferAccepted extends DomainEvent implements NotifiesUsers
{
    /** @param int[] $rejectedTechnicianIds */
    public function __construct(
        public ServiceRequest $request,
        public int $technicianId,
        public float $price,
        public array $rejectedTechnicianIds = []
    ) {
    }

    public function notices(): array
    {
        $title = $this->request->title();
        $notices = [new UserNotice(
            $this->technicianId,
            sprintf('Your offer on "%s" was accepted for %s EGP. The customer\'s contact details are now on the job page.', $title, number_format($this->price)),
            '/technician/jobs'
        )];
        foreach (array_unique($this->rejectedTechnicianIds) as $technicianId) {
            $notices[] = new UserNotice($technicianId, sprintf('The customer chose another offer for "%s".', $title), '/technician/offers');
        }
        return $notices;
    }
}
