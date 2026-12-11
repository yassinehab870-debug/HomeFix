<?php
/**
 * FR-4.3: customer account moderation (Phase 1 table layout).
 *
 * @var array<int, array{user: App\Models\User, profile: ?App\Models\CustomerProfile, requests: int}> $customers
 */
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('users', 22) ?></span>
                Customer Account Moderation (<?= count($customers) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Search customers, review submission volumes, and suspend or restore accounts.</p>
        </div>
        <div class="table-filter-bar">
            <input type="search" class="filter-input" placeholder="Search customers..." aria-label="Search customers" data-filter-input="#cust-table tbody tr[data-row]">
        </div>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table" id="cust-table">
            <thead>
                <tr>
                    <th style="width:60px;">#ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Registered Address</th>
                    <th>Total Requests</th>
                    <th>Account Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers === []): ?>
                    <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No customers registered.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $row): ?>
                    <?php $c = $row['user']; $id = (int) $c->id(); $address = $row['profile']?->address(); ?>
                    <tr data-row>
                        <td class="td-id">#<?= $id ?></td>
                        <td style="font-weight:700;color:var(--text-primary);"><?= e($c->fullName()) ?></td>
                        <td><?= e($c->email()) ?></td>
                        <td><?= $c->phone() ? '📞 ' . e($c->phone()) : '<span style="color:var(--text-muted);">—</span>' ?></td>
                        <td>📍 <?= e($address !== null && $address !== '' ? $address : 'Not provided') ?><?php if ($row['profile']?->district()): ?><div style="font-size:12px;color:var(--text-muted);"><?= e($row['profile']->district()) ?></div><?php endif; ?></td>
                        <td><strong><?= (int) $row['requests'] ?></strong> submissions</td>
                        <td>
                            <?php if ($c->isActive()): ?>
                                <span class="badge badge-accepted">Active</span>
                            <?php else: ?>
                                <span class="badge badge-cancelled" style="background:#FEE2E2;color:#991B1B;">Suspended</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <?php if ($c->isActive()): ?>
                                <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);" data-panel-toggle="suspend-<?= $id ?>">Suspend</button>
                            <?php else: ?>
                                <form method="POST" action="<?= e(url('/admin/users/' . $id . '/reactivate')) ?>" style="margin:0;" data-confirm="Reactivate customer #<?= $id ?>? They will be able to sign in again.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#059669;border-color:#A7F3D0;">Reactivate</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($c->isActive()): ?>
                        <?= $this->partial('partials/reason-row', [
                            'id' => 'suspend-' . $id, 'colspan' => 8, 'action' => url('/admin/users/' . $id . '/suspend'),
                            'label' => 'Reason for suspending ' . $c->fullName() . ' (optional, kept in the audit log)',
                            'placeholder' => 'e.g. Posted spam requests', 'button' => 'Suspend Account', 'buttonClass' => 'btn-danger',
                            'hint' => 'The customer is signed out on their next page load and cannot sign in until reactivated.',
                        ]) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr data-filter-empty hidden><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No customers match your search.</td></tr>
            </tbody>
        </table>
    </div>
</section>
