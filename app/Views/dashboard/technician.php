<?php
/** @var App\Models\User $user  @var App\Models\TechnicianProfile|null $profile  @var array<string, int> $stats */
$specialty = $profile?->categoryName() ?? 'your specialty';
?>
<?= $this->partial('partials/verification-banner', ['profile' => $profile]) ?>
<div class="welcome-banner">
    <div class="welcome-banner-text">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap;">
            <h1 style="margin:0;">Technician Workspace — <?= e($user->fullName()) ?></h1>
            <?php if ($profile?->isVerified()): ?>
                <span class="verify-pill verified">✓ Verified Pro</span>
            <?php else: ?>
                <span class="verify-pill pending">⏳ Verification Pending</span>
            <?php endif; ?>
        </div>
        <p>
            Specialty: <strong><?= e($specialty) ?></strong>
            <?php if ($profile?->serviceArea()): ?> · Service Area: <strong><?= e($profile->serviceArea()) ?></strong><?php endif; ?>
            <?php if ($profile && $profile->experienceYears() > 0): ?> · Experience: <strong><?= (int) $profile->experienceYears() ?> years</strong><?php endif; ?>
            · Rating: <strong>⭐ <?= e($profile?->ratingLabel() ?? 'New') ?><?= $profile?->ratingAvg() !== null ? ' / 5.0' : '' ?></strong> (<?= $jobsDone = (int) ($profile?->completedJobs() ?? 0) ?> <?= $jobsDone === 1 ? 'job' : 'jobs' ?>)
        </p>
    </div>
    <div class="welcome-banner-action">
        <a href="<?= e(url('/technician/requests')) ?>" class="btn btn-accent" style="white-space:nowrap;">
            <?= icon('search', 18) ?>
            Browse Open Requests
        </a>
    </div>
</div>

<div class="stats-grid">
    <?= $this->partial('partials/stat-card', ['color' => 'blue', 'label' => 'Open in ' . $specialty, 'icon' => 'log', 'value' => $stats['open_in_specialty'], 'note' => 'Awaiting technician offers']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'orange', 'label' => 'My Active Offers', 'icon' => 'tag', 'value' => $stats['active_offers'], 'note' => 'Pending customer decision']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'navy', 'label' => 'My Assigned Jobs', 'icon' => 'tool', 'value' => $stats['assigned'], 'note' => 'In progress or scheduled']) ?>
    <?= $this->partial('partials/stat-card', ['color' => 'green', 'label' => 'Completed Jobs', 'icon' => 'check', 'value' => $stats['completed'], 'note' => 'Avg Rating: ⭐ ' . e($profile?->ratingLabel() ?? 'New')]) ?>
</div>
