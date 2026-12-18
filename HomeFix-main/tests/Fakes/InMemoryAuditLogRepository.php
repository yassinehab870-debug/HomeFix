<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\AuditLog;
use App\Repositories\AuditLogRepositoryInterface;

final class InMemoryAuditLogRepository implements AuditLogRepositoryInterface
{
    /** @var AuditLog[] in insertion order */
    public array $entries = [];

    public function record(AuditLog $entry): void
    {
        $this->entries[] = new AuditLog(
            count($this->entries) + 1, $entry->adminId(), $entry->action(), $entry->targetType(), $entry->targetId(), $entry->reason()
        );
    }

    public function latest(int $limit = 100, ?string $action = null): array
    {
        $rows = array_reverse($this->entries);
        if ($action !== null && $action !== '') {
            $rows = array_filter($rows, static fn (AuditLog $l): bool => $l->action() === $action);
        }
        return array_slice(array_values($rows), 0, $limit);
    }

    /** @return string[] actions recorded, oldest first */
    public function actions(): array
    {
        return array_map(static fn (AuditLog $l): string => $l->action(), $this->entries);
    }

    public function last(): ?AuditLog
    {
        return $this->entries === [] ? null : $this->entries[count($this->entries) - 1];
    }
}
