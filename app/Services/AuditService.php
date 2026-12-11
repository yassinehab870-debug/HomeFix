<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\AuditLogRepositoryInterface;

/**
 * FR-4.7 audit trail: every administrator action is written here with who, what, which
 * record and (when given) why. Reasons are trimmed to the 500-character column size.
 * Services do not call it directly: they dispatch events and WriteAuditLogListener stores them.
 */
final class AuditService
{
    public const PAGE_SIZE = 100;

    public function __construct(private AuditLogRepositoryInterface $logs)
    {
    }

    public function record(
        User $admin,
        string $action,
        string $targetType,
        ?int $targetId,
        ?string $reason = null
    ): void {
        $this->store(new AuditLog(null, $admin->id(), $action, $targetType, $targetId, $reason));
    }

    /** Saves an entry built elsewhere (WriteAuditLogListener), normalising the reason. */
    public function store(AuditLog $entry): void
    {
        $reason = $entry->reason() === null ? null : trim($entry->reason());
        if ($reason === '') {
            $reason = null;
        }
        if ($reason !== null && mb_strlen($reason) > 500) {
            $reason = mb_substr($reason, 0, 500);
        }

        $this->logs->record(new AuditLog(
            null,
            $entry->adminId(),
            $entry->action(),
            $entry->targetType(),
            $entry->targetId(),
            $reason
        ));
    }

    /**
     * Newest entries, optionally only one kind of action (unknown actions are ignored).
     *
     * @return AuditLog[]
     */
    public function latest(?string $action = null, int $limit = self::PAGE_SIZE): array
    {
        $action = $action !== null && isset(AuditLog::ACTIONS[$action]) ? $action : null;

        return $this->logs->latest($limit, $action);
    }
}
