<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\AuditLog;

interface AuditLogRepositoryInterface
{
    public function record(AuditLog $entry): void;

    /**
     * Newest first, with the admin's name and a readable name for the target.
     *
     * @return AuditLog[]
     */
    public function latest(int $limit = 100, ?string $action = null): array;
}
