<?php
/**
 * FR-4.5: monitor every service request and cancel policy-violating ones with an audited reason.
 *
 * @var App\Models\ServiceRequest[] $requests  @var string $status current filter ('' = all)
 */
$filters = ['' => 'All', 'pending' => 'Open', 'accepted' => 'Assigned', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('requests', 22) ?></span>
                Service Requests Monitoring & Cancellation (<?= count($requests) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Monitor open and active jobs. Cancel fraudulent or policy-violating requests with an audited cancellation reason.</p>
        </div>
        <div class="table-filter-bar">
            <input type="search" class="filter-input" placeholder="Search requests..." aria-label="Search requests" data-filter-input="#admin-requests-table tbody tr[data-row]">
        </div>
    </div>

    <nav class="category-quick-pills" aria-label="Filter by status" style="margin: 0 0 16px;">
        <?php foreach ($filters as $value => $label): ?>
            <a href="<?= e(url('/admin/requests', $value === '' ? [] : ['status' => $value])) ?>" class="category-pill-btn<?= $status === $value ? ' active' : '' ?>" style="text-decoration:none;"<?= $status === $value ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="data-table-wrapper">
        <table class="data-table" id="admin-requests-table">
            <thead>
                <tr>
                    <th style="width: 60px;">#ID</th>
                    <th>Customer</th>
                    <th>Problem & District</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Assigned Tech</th>
                    <th>Date</th>
                    <th style="text-align:right;">Admin Control</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($requests === []): ?>
                    <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No service requests recorded<?= $status !== '' ? ' with this status' : '' ?>.</td></tr>
                <?php endif; ?>
                <?php foreach ($requests as $r): ?>
                    <?php $id = (int) $r->id(); $cancellable = App\Domain\RequestStatus::isAdminCancellable($r->status()); ?>
                    <tr data-row>
                        <td class="td-id">#<?= $id ?></td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-primary);"><?= e($r->customerName()) ?></div>
                            <?php if ($r->customerPhone()): ?><div style="font-size: 12px; color: var(--text-secondary);">📞 <?= e($r->customerPhone()) ?></div><?php endif; ?>
                        </td>
                        <td class="td-title">
                            <div style="font-weight: 600; color: var(--text-primary);"><?= e($r->title()) ?></div>
                            <div style="font-size: 12px; color: var(--text-secondary); max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= e($r->description()) ?>">
                                <?= e($r->description()) ?>
                            </div>
                            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">
                                📍 <?= e($r->district() ?: 'Cairo') ?> · Urgency: <?= e($r->urgency()) ?>
                                <?php if ($r->finalPrice() !== null): ?> · 💵 <?= e(egp($r->finalPrice())) ?><?php elseif ($r->budget() !== null): ?> · Budget <?= e(egp($r->budget())) ?><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="td-category"><span style="width: 8px; height: 8px; border-radius: 50%; background: var(--secondary);"></span> <?= e($r->categoryName()) ?></span>
                        </td>
                        <td>
                            <span class="badge badge-<?= e(status_badge_class($r->status())) ?>"><?= e(status_label($r->status())) ?></span>
                            <?php if ($r->status() === 'cancelled' && $r->cancelReason()): ?>
                                <div style="font-size:11px;color:var(--danger);margin-top:2px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($r->cancelReason()) ?>">
                                    Reason: <?= e($r->cancelReason()) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r->technicianName()): ?>
                                <div style="font-weight: 600; color: var(--text-primary); font-size: 13px;">🔧 <?= e($r->technicianName()) ?></div>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 12px;">— Unassigned (<?= $r->totalOffers() ?> offers) —</span>
                            <?php endif; ?>
                        </td>
                        <td style="color: var(--text-secondary); font-size: 12px;"><?= e(date('M d, Y', (int) strtotime((string) $r->createdAt()))) ?></td>
                        <td style="text-align:right;">
                            <?php if ($cancellable): ?>
                                <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);" data-panel-toggle="cancel-<?= $id ?>">Cancel Job</button>
                            <?php else: ?>
                                <span style="font-size:12px;color:var(--text-muted);">Locked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($cancellable): ?>
                        <?= $this->partial('partials/reason-row', [
                            'id' => 'cancel-' . $id, 'colspan' => 8, 'action' => url('/admin/requests/' . $id . '/cancel'),
                            'field' => 'cancel_reason', 'required' => true,
                            'label' => 'Cancellation reason for request #' . $id . ' ("' . $r->title() . '")',
                            'value' => 'Cancelled by administrator for platform policy compliance.',
                            'button' => 'Cancel Request', 'buttonClass' => 'btn-danger',
                            'hint' => 'The reason is sent to the customer and technicians and kept in the audit log.',
                        ]) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr data-filter-empty hidden><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No requests match your search.</td></tr>
            </tbody>
        </table>
    </div>
</section>
