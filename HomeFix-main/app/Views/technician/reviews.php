<?php
/**
 * FR-3.4: completed jobs with the customer's review. Hidden reviews are not shown.
 *
 * @var App\Models\TechnicianProfile $profile
 * @var App\Models\ServiceRequest[] $jobs
 */
?>
<section style="margin-bottom: 36px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('star', 22) ?></span>
                Completed Jobs &amp; Customer Reviews (<?= count($jobs) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                Past repairs successfully executed, final cash collected, and verified customer feedback.
                Your rating: <strong>⭐ <?= e($profile->ratingLabel()) ?></strong><?= $profile->ratingAvg() !== null ? ' / 5.0 from ' . (int) $profile->ratingCount() . ' review' . ($profile->ratingCount() === 1 ? '' : 's') : '' ?>.
            </p>
        </div>
    </div>

    <div class="dashboard-form-card" style="padding: 0; overflow-x: auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Job Title</th>
                    <th>Customer</th>
                    <th>District</th>
                    <th>Final Price</th>
                    <th>Completed On</th>
                    <th>Rating &amp; Review</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $job): ?>
                    <?php $rating = $job->extra('review_rating'); $hidden = (bool) $job->extra('review_hidden'); ?>
                    <tr>
                        <td class="td-id">#<?= (int) $job->id() ?></td>
                        <td><strong><?= e($job->title()) ?></strong></td>
                        <td><?= e($job->customerName()) ?></td>
                        <td><?= e($job->district() ?: '—') ?></td>
                        <td>
                            <strong style="color:#059669;"><?= e(egp($job->finalPrice())) ?></strong>
                            <small style="color:var(--text-muted);display:block;">Cash</small>
                        </td>
                        <td><?= e(date('M d, Y', strtotime((string) ($job->completedAt() ?? $job->createdAt())))) ?></td>
                        <td>
                            <?php if ($rating !== null && !$hidden): ?>
                                <span style="color:#F59E0B;font-weight:700;"><?= str_repeat('★', (int) $rating) . str_repeat('☆', 5 - (int) $rating) ?> (<?= (int) $rating ?>/5)</span>
                                <?php if ($job->extra('review_comment')): ?>
                                    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">“<?= e($job->extra('review_comment')) ?>”</div>
                                <?php endif; ?>
                            <?php elseif ($hidden): ?>
                                <span style="font-size:12px;color:var(--text-muted);">Review removed by a moderator</span>
                            <?php else: ?>
                                <span style="font-size:12px;color:var(--text-muted);">Awaiting customer review</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($jobs === []): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No completed jobs yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
