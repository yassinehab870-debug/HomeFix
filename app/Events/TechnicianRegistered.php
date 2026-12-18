<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\User;

/** FR-1.2 / FR-4.2: a technician signed up; every active administrator is asked to verify them. */
final class TechnicianRegistered extends DomainEvent implements NotifiesUsers
{
    /** @param User[] $admins */
    public function __construct(public User $technician, public string $specialty, public array $admins)
    {
    }

    public function notices(): array
    {
        $message = sprintf('New technician %s (%s) is waiting for verification.', $this->technician->fullName(), $this->specialty);
        $notices = [];
        foreach ($this->admins as $admin) {
            if ($admin->isActive()) {
                $notices[] = new UserNotice((int) $admin->id(), $message, '/admin/technicians');
            }
        }
        return $notices;
    }
}
