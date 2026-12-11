<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\User;

/** FR-4.2: an administrator verified a technician. */
final class TechnicianVerified extends AdminEvent implements NotifiesUsers
{
    public function __construct(User $admin, public int $technicianId)
    {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return AuditLog::TECHNICIAN_VERIFY;
    }

    protected function targetType(): string
    {
        return AuditLog::TARGET_USER;
    }

    protected function targetId(): ?int
    {
        return $this->technicianId;
    }

    public function notices(): array
    {
        return [new UserNotice(
            $this->technicianId,
            'Your HomeFix account has been verified. You can now send offers on requests in your specialty.',
            '/technician/requests'
        )];
    }
}
