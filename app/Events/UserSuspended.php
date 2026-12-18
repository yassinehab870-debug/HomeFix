<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\User;

/**
 * FR-4.3: an administrator suspended an account. No notification: the user is signed out
 * and cannot sign in to read it; the login page tells them the account is suspended.
 */
final class UserSuspended extends AdminEvent
{
    public function __construct(User $admin, public User $user, public ?string $reason = null)
    {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return AuditLog::USER_SUSPEND;
    }

    protected function targetType(): string
    {
        return AuditLog::TARGET_USER;
    }

    protected function targetId(): ?int
    {
        return $this->user->id();
    }

    protected function reason(): ?string
    {
        return $this->reason;
    }
}
