<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\ServiceRequest;
use App\Models\User;

/** FR-4.5 / D19: an administrator cancelled a request; everyone involved is told why. */
final class RequestCancelledByAdmin extends AdminEvent implements NotifiesUsers
{
    /** @param int[] $pendingTechnicianIds */
    public function __construct(
        User $admin,
        public ServiceRequest $request,
        public string $reason,
        public array $pendingTechnicianIds = []
    ) {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return AuditLog::REQUEST_CANCEL;
    }

    protected function targetType(): string
    {
        return AuditLog::TARGET_REQUEST;
    }

    protected function targetId(): ?int
    {
        return $this->request->id();
    }

    protected function reason(): ?string
    {
        return $this->reason;
    }

    public function notices(): array
    {
        $title = $this->request->title();
        $notices = [new UserNotice(
            $this->request->customerId(),
            sprintf('An administrator cancelled your request "%s". Reason: %s', $title, $this->reason),
            '/customer/requests/' . $this->request->id()
        )];
        if ($this->request->assignedTechnicianId() !== null) {
            $notices[] = new UserNotice(
                $this->request->assignedTechnicianId(),
                sprintf('An administrator cancelled the job "%s". Reason: %s', $title, $this->reason),
                '/technician/jobs'
            );
        }
        foreach (array_unique($this->pendingTechnicianIds) as $technicianId) {
            $notices[] = new UserNotice(
                $technicianId,
                sprintf('The request "%s" was closed by an administrator, so your offer was closed.', $title),
                '/technician/offers'
            );
        }
        return $notices;
    }
}
