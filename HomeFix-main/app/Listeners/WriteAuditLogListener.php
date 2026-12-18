<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AuditableEvent;
use App\Events\DomainEvent;
use App\Services\AuditService;

/** FR-4.7: writes one audit_logs row for every administrator event. */
final class WriteAuditLogListener implements ListenerInterface
{
    public function __construct(private AuditService $audit)
    {
    }

    public function handle(DomainEvent $event): void
    {
        if (!$event instanceof AuditableEvent) {
            return;
        }
        $entry = $event->auditEntry();
        if ($entry !== null) {
            $this->audit->store($entry);
        }
    }
}
