<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\User;

/** FR-4.2: an administrator revoked a technician's verification. */
final class TechnicianRevoked extends AdminEvent implements NotifiesUsers
{
    public function __construct(User $admin, public int $technicianId, public ?string $reason = null)
    {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return AuditLog::TECHNICIAN_REVOKE;
    }

    protected function targetType(): string
    {
        return AuditLog::TARGET_USER;
    }

    protected function targetId(): ?int
    {
        return $this->technicianId;
    }

    protected function reason(): ?string
    {
        return $this->reason;
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->technicianId,
            'An administrator revoked your verification. You cannot send new offers until your account is verified again.'
                . ($this->reason !== null ? ' Reason: ' . $this->reason : ''),
            '/technician/dashboard'
        )];
    }
}
