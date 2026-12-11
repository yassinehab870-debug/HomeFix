<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\User;

/** FR-4.3: an administrator reactivated a suspended account. */
final class UserReactivated extends AdminEvent implements NotifiesUsers
{
    public function __construct(User $admin, public User $user)
    {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return AuditLog::USER_REACTIVATE;
    }

    protected function targetType(): string
    {
        return AuditLog::TARGET_USER;
    }

    protected function targetId(): ?int
    {
        return $this->user->id();
    }

    public function notices(): array
    {
        return [new UserNotice((int) $this->user->id(), 'Your HomeFix account has been reactivated. Welcome back!', $this->user->homePath())];
    }
}
