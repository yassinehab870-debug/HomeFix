<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\AuditLog;

final class AuditLogRepository extends Repository implements AuditLogRepositoryInterface
{
    public function record(AuditLog $entry): void
    {
        $this->execute(
            'INSERT INTO audit_logs (admin_id, action, target_type, target_id, reason) VALUES (?, ?, ?, ?, ?)',
            [$entry->adminId(), $entry->action(), $entry->targetType(), $entry->targetId(), $entry->reason()]
        );
    }

    public function latest(int $limit = 100, ?string $action = null): array
    {
        $sql = "SELECT l.*, a.full_name AS admin_name,
                       COALESCE(tu.full_name, sr.title, rr.title, c.name, m.label) AS target_name
                FROM audit_logs l
                LEFT JOIN users a ON a.id = l.admin_id
                LEFT JOIN users tu ON l.target_type = 'user' AND tu.id = l.target_id
                LEFT JOIN service_requests sr ON l.target_type = 'service_request' AND sr.id = l.target_id
                LEFT JOIN reviews rv ON l.target_type = 'review' AND rv.id = l.target_id
                LEFT JOIN service_requests rr ON rr.id = rv.request_id
                LEFT JOIN categories c ON l.target_type = 'category' AND c.id = l.target_id
                LEFT JOIN menu_items m ON l.target_type = 'menu_item' AND m.id = l.target_id";
        $params = [];
        if ($action !== null && $action !== '') {
            $sql .= ' WHERE l.action = ?';
            $params[] = $action;
        }
        $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . max(1, min($limit, 500));

        return array_map([AuditLog::class, 'fromRow'], $this->fetchAll($sql, $params));
    }
}
