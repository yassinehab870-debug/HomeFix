<?php
/**
 * FR-4.7: read-only history of administrator actions (who, what, which record, why).
 *
 * @var App\Models\AuditLog[] $entries  @var string $action current filter  @var int $limit
 */
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('log', 22) ?></span>
                Audit Log
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Every verification, suspension, cancellation, moderation and settings change made by an administrator. Entries cannot be edited. Showing the latest <?= (int) $limit ?>.</p>
        </div>
        <div class="table-filter-bar" style="gap:10px;flex-wrap:wrap;">
            <form method="GET" action="<?= e(url('/admin/audit-log')) ?>" style="margin:0;">
                <?php if (!App\Core\Config::get('app.clean_urls', true)): ?><input type="hidden" name="route" value="/admin/audit-log"><?php endif; ?>
                <select id="audit-action" name="action" class="filter-input" data-autosubmit aria-label="Filter by action" style="min-width:200px;">
                    <option value="">All actions</option>
                    <?php foreach (App\Models\AuditLog::ACTIONS as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $action === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-outline btn-sm">Filter</button></noscript>
            </form>
            <input type="search" class="filter-input" placeholder="Search entries..." aria-label="Search entries" data-filter-input="#audit-table tbody tr[data-row]">
        </div>
    </div>

    <?= $this->partial('partials/audit-table', ['entries' => $entries, 'tableId' => 'audit-table']) ?>
</section>
