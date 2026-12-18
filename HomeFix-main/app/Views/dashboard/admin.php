<?php /** @var App\Models\User $user  @var array<string, int> $stats  @var App\Models\AuditLog[] $activity */ ?>
<div class="welcome-banner">
    <div class="welcome-banner-text">
        <h1>Platform Control Center 📊</h1>
        <p>Welcome, <strong><?= e($user->fullName()) ?></strong>. Verify incoming technicians, manage categories, moderate service requests and reviews, and suspend or reactivate accounts in real time.</p>
    </div>
    <div class="welcome-banner-action" style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= e(url('/admin/technicians')) ?>" class="btn btn-accent" style="white-space:nowrap;">
            <?php if ($stats['pending_technicians'] > 0): ?>
                <span class="btn-count"><?= (int) $stats['pending_technicians'] ?></span>
            <?php endif; ?>
            Review Technicians
        </a>
        <a href="<?= e(url('/')) ?>" class="btn btn-outline" style="border-color: rgba(255,255,255,0.4); color: #fff; white-space:nowrap;">
            Visit Marketplace &rarr;
        </a>
    </div>
</div>

<div class="stats-grid">
    <?= $this->partial('partials/stat-card', ['color' => 'purple', 'label' => 'Registered Customers', 'icon' => 'users', 'value' => $stats['customers'], 'note' => (int) $stats['active_customers'] . ' active accounts']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'blue', 'label' => 'Technicians', 'icon' => 'tool', 'value' => $stats['technicians'], 'note' => (int) $stats['verified_technicians'] . ' verified · <strong>' . (int) $stats['pending_technicians'] . ' pending</strong>']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'orange', 'label' => 'Total Requests', 'icon' => 'requests', 'value' => $stats['requests'], 'note' => (int) $stats['completed'] . ' completed · ' . (int) $stats['cancelled'] . ' cancelled']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'red', 'label' => 'Open / In Progress', 'icon' => 'log', 'value' => $stats['pending'] . ' open', 'note' => (int) $stats['assigned'] . ' assigned / in progress']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'green', 'label' => 'Platform Admins', 'icon' => 'lock', 'value' => $stats['admins'], 'note' => 'Authorized personnel']) ?>
</div>

<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('log', 22) ?></span>
                Recent Admin Activity
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">The latest moderation and settings changes. Open the audit log for the full history.</p>
        </div>
        <a href="<?= e(url('/admin/audit-log')) ?>" class="btn btn-outline btn-sm">View Audit Log &rarr;</a>
    </div>
    <?= $this->partial('partials/audit-table', ['entries' => $activity]) ?>
</section>
