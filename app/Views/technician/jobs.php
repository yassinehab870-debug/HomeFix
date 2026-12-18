<?php
/**
 * FR-3.3: jobs awarded to the technician, with customer contact (shown only after assignment).
 *
 * @var App\Models\ServiceRequest[] $jobs
 */
?>
<section style="margin-bottom: 36px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('briefcase', 22) ?></span>
                My Assigned Jobs (<?= count($jobs) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Jobs awarded to you. Contact the customer directly, start the job, and mark completed when done.</p>
        </div>
    </div>

    <?php if ($jobs === []): ?>
        <div class="empty-state">
            <h3>No active jobs</h3>
            <p>When a customer accepts one of your offers, the job and their contact details appear here.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($jobs as $job): ?>
        <?php $jid = (int) $job->id(); ?>
        <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 22px 26px; border-left: 4px solid <?= $job->status() === 'in_progress' ? 'var(--secondary)' : 'var(--accent)' ?>;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span class="td-id">#<?= $jid ?></span>
                        <span class="badge badge-<?= e(status_badge_class($job->status())) ?>"><?= e(status_label($job->status())) ?></span>
                        <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);"></span> <?= e($job->categoryName()) ?></span>
                        <?php if ($job->urgency() === 'Emergency'): ?><span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span><?php endif; ?>
                    </div>
                    <h3 style="font-size: 17px; font-weight: 700; margin: 8px 0 4px 0; color: var(--text-primary);"><?= e($job->title()) ?></h3>
                    <p style="font-size: 13px; color: var(--text-secondary); margin: 0; max-width: 700px; line-height: 1.5;"><?= nl2br(e($job->description())) ?></p>
                    <?php if ($job->preferredTime()): ?><div style="font-size:12px;color:var(--text-muted);margin-top:6px;">🕒 Preferred: <?= e($job->preferredTime()) ?></div><?php endif; ?>
                    <?= $this->partial('partials/photo-strip', ['photos' => $job->attachments()]) ?>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <?php if ($job->status() === 'accepted'): ?>
                        <form method="POST" action="<?= e(url('/technician/jobs/' . $jid . '/start')) ?>" data-confirm="Start job #<?= $jid ?> now? The customer will be notified.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-secondary" style="font-size: 13px; padding: 8px 18px; display:inline-flex; align-items:center; gap:6px;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                Start Job
                            </button>
                        </form>
                    <?php elseif ($job->status() === 'in_progress'): ?>
                        <form method="POST" action="<?= e(url('/technician/jobs/' . $jid . '/complete')) ?>" data-confirm="<?= e('Mark job #' . $jid . ' as completed and confirm you collected ' . egp($job->finalPrice()) . ' in cash?') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-accent" style="font-size: 13px; padding: 8px 18px; display:inline-flex; align-items:center; gap:6px; background:#10B981; border-color:#059669;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                Mark Completed (Cash Collected)
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div style="background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: 10px; padding: 14px 18px; margin-top: 14px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; font-size: 13px;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Customer Name</span>
                    <strong style="color: var(--text-primary); font-size: 14px;"><?= e($job->customerName()) ?></strong>
                </div>
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Phone Number</span>
                    <?php if ($job->customerPhone()): ?>
                        <a href="tel:<?= e($job->customerPhone()) ?>" style="color: var(--secondary); font-weight: 700; font-size: 14px; text-decoration:none;">📞 <?= e($job->customerPhone()) ?></a>
                    <?php else: ?>—<?php endif; ?>
                </div>
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Exact Address</span>
                    <span style="color: var(--text-primary);">📍 <?= e($job->visitAddress() ?? '—') ?><?php if ($job->district()): ?> (<?= e($job->district()) ?>)<?php endif; ?></span>
                </div>
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Agreed Price &amp; Payment</span>
                    <strong style="color: #059669; font-size: 14px;">💵 <?= e(egp($job->finalPrice())) ?> (Cash)</strong>
                    <?php if ($job->extra('includes_materials')): ?><span style="font-size: 11px; color: var(--text-muted); display:block;">Includes materials</span><?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>
