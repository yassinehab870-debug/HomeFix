<?php /** @var App\Models\User $user  @var array<string, int> $stats */ ?>
<div class="welcome-banner">
    <div class="welcome-banner-text">
        <h1>Hello, <?= e($user->fullName()) ?> 👋</h1>
        <p>Welcome to your home maintenance hub. Submit new repair requests, compare offers, track technician assignments, and monitor job progress in real time.</p>
    </div>
    <div class="welcome-banner-action">
        <a href="<?= e(url('/customer/requests/new')) ?>" class="btn btn-accent" style="white-space:nowrap;">
            <?= icon('plus', 18) ?>
            New Service Request
        </a>
    </div>
</div>

<div class="stats-grid">
    <?= $this->partial('partials/stat-card', ['color' => 'blue', 'label' => 'Total Requests', 'icon' => 'requests', 'value' => $stats['total'], 'note' => 'Lifetime submissions']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'orange', 'label' => 'Open Requests', 'icon' => 'log', 'value' => $stats['pending'], 'note' => 'Awaiting offers']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'navy', 'label' => 'Assigned / In Progress', 'icon' => 'tool', 'value' => $stats['assigned'], 'note' => 'Jobs being worked on']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'green', 'label' => 'Completed Jobs', 'icon' => 'check', 'value' => $stats['completed'], 'note' => 'Repairs successfully resolved']) ?>
</div>
