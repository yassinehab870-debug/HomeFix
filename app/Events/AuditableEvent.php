<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AuditLog;

/** An event that leaves a row in the audit log (FR-4.7) when an administrator caused it. */
interface AuditableEvent
{
    /** The entry to record, or null when no administrator was involved. */
    public function auditEntry(): ?AuditLog;
}
