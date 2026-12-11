<?php
/**
 * Audit entries as a table (Audit Log page and the admin dashboard).
 *
 * @var App\Models\AuditLog[] $entries  @var string|null $tableId
 */
$tones = [
    'positive' => 'background:#D1FAE5;color:#065F46;',
    'negative' => 'background:#FEE2E2;color:#991B1B;',
    'neutral'  => 'background:#DBEAFE;color:#1E40AF;',
];
?>
<div class="data-table-wrapper">
    <table class="data-table"<?= !empty($tableId) ? ' id="' . e($tableId) . '"' : '' ?>>
        <thead>
            <tr>
                <th style="width:160px;">When</th>
                <th>Administrator</th>
                <th>Action</th>
                <th>Record</th>
                <th>Reason / Details</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($entries === []): ?>
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">No administrator actions recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($entries as $entry): ?>
                <tr data-row>
                    <td style="color: var(--text-secondary); font-size: 12px; white-space:nowrap;"><?= e(date('M d, Y g:ia', (int) strtotime((string) $entry->createdAt()))) ?></td>
                    <td style="font-weight:600;color:var(--text-primary);"><?= e($entry->adminName()) ?></td>
                    <td><span class="badge" style="<?= $tones[$entry->tone()] ?>"><?= e($entry->actionLabel()) ?></span></td>
                    <td style="font-size:13px;"><?= e($entry->targetLabel()) ?></td>
                    <td style="font-size:13px;color:var(--text-secondary);max-width:320px;"><?= $entry->reason() !== null ? e($entry->reason()) : '<span style="color:var(--text-muted);">—</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($entries !== [] && !empty($tableId)): ?>
                <tr data-filter-empty hidden><td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">No entries match your search.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
