<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;
use App\Models\User;

/** Base for events caused by an administrator: each one is audited. */
abstract class AdminEvent extends DomainEvent implements AuditableEvent
{
    public function __construct(public User $admin)
    {
    }

    abstract protected function action(): string;

    abstract protected function targetType(): string;

    abstract protected function targetId(): ?int;

    protected function reason(): ?string
    {
        return null;
    }

    public function auditEntry(): ?AuditLog
    {
        return new AuditLog(
            null,
            $this->admin->id(),
            $this->action(),
            $this->targetType(),
            $this->targetId(),
            $this->reason()
        );
    }
}
