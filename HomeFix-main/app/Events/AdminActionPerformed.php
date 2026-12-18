<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\User;

/**
 * Any other administrator change that only needs an audit row: category and menu CRUD,
 * review visibility, admin account creation (FR-4.4, 4.5, 4.6, 4.7).
 */
final class AdminActionPerformed extends AdminEvent
{
    public function __construct(
        User $admin,
        public string $action,
        public string $targetType,
        public ?int $targetId,
        public ?string $reason = null
    ) {
        parent::__construct($admin);
    }

    protected function action(): string
    {
        return $this->action;
    }

    protected function targetType(): string
    {
        return $this->targetType;
    }

    protected function targetId(): ?int
    {
        return $this->targetId;
    }

    protected function reason(): ?string
    {
        return $this->reason;
    }
}
