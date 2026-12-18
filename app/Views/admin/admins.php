<?php
/**
 * Administrator accounts. Only a signed-in admin can add another (FR-1.12).
 *
 * @var App\Models\User[] $admins  @var App\Models\User $me
 */
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('shield', 22) ?></span>
                Platform Administrators (<?= count($admins) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Authorized personnel with full access to the control center. New administrators can only be added by an existing one.</p>
        </div>
        <a href="<?= e(url('/admin/admins/new')) ?>" class="btn btn-primary btn-sm"><?= icon('plus', 16) ?> Register New Admin</a>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">#ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Member Since</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td class="td-id">#<?= (int) $admin->id() ?></td>
                        <td style="font-weight:700;color:var(--text-primary);">
                            <?= e($admin->fullName()) ?>
                            <?php if ($admin->id() === $me->id()): ?><span class="badge badge-accepted" style="margin-left:6px;">You</span><?php endif; ?>
                        </td>
                        <td><?= e($admin->email()) ?></td>
                        <td style="color: var(--text-secondary); font-size: 13px;"><?= $admin->createdAt() ? e(date('M d, Y', (int) strtotime($admin->createdAt()))) : '—' ?></td>
                        <td>
                            <?php if ($admin->isActive()): ?>
                                <span class="badge badge-accepted">Active</span>
                            <?php else: ?>
                                <span class="badge badge-cancelled">Suspended</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
