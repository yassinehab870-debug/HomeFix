<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ServiceRequest;

/** FR-2.5: the customer cancelled their own request. */
final class RequestCancelled extends DomainEvent implements NotifiesUsers
{
    /** @param int[] $pendingTechnicianIds technicians whose pending offers were closed */
    public function __construct(public ServiceRequest $request, public array $pendingTechnicianIds = [])
    {
    }

    public function notices(): array
    {
        $title = $this->request->title();
        $notices = [];
        if ($this->request->assignedTechnicianId() !== null) {
            $notices[] = new UserNotice(
                $this->request->assignedTechnicianId(),
                sprintf('The customer cancelled "%s". The job has been removed from your schedule.', $title),
                '/technician/jobs'
            );
        }
        foreach (array_unique($this->pendingTechnicianIds) as $technicianId) {
            $notices[] = new UserNotice($technicianId, sprintf('The customer cancelled "%s", so your offer was closed.', $title), '/technician/offers');
        }
        return $notices;
    }
}
