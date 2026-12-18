<?php
/**
 * FR-4.5: review moderation. Hidden reviews leave the public lists but still count in the
 * technician's rating (D5).
 *
 * @var App\Models\Review[] $reviews
 */
$hidden = count(array_filter($reviews, static fn ($r): bool => $r->isHidden()));
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('star', 22) ?></span>
                Customer Reviews & Moderation (<?= count($reviews) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Monitor ratings submitted by customers. Hide abusive or spam comments without breaking rating aggregates. <?= $hidden ?> hidden.</p>
        </div>
        <?php if ($reviews !== []): ?>
            <div class="table-filter-bar">
                <input type="search" class="filter-input" placeholder="Search reviews..." aria-label="Search reviews" data-filter-input="#reviews-table tbody tr[data-row]">
            </div>
        <?php endif; ?>
    </div>

    <?php if ($reviews === []): ?>
        <div class="dashboard-form-card" style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 14px;">
            No customer reviews submitted yet.
        </div>
    <?php else: ?>
        <div class="data-table-wrapper">
            <table class="data-table" id="reviews-table">
                <thead>
                    <tr>
                        <th style="width:60px;">#ID</th>
                        <th>Job Title</th>
                        <th>Customer</th>
                        <th>Technician</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Visibility</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rev): ?>
                        <?php $id = (int) $rev->id(); $stars = $rev->rating(); ?>
                        <tr data-row>
                            <td class="td-id">#<?= $id ?></td>
                            <td><strong><?= e($rev->requestTitle()) ?></strong><div style="font-size:11px;color:var(--text-muted);">Request #<?= $rev->requestId() ?></div></td>
                            <td><?= e($rev->customerName()) ?></td>
                            <td>🔧 <?= e($rev->technicianName()) ?></td>
                            <td>
                                <span style="color:#D97706;font-weight:700;white-space:nowrap;" aria-label="<?= $stars ?> out of 5 stars">
                                    <?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?> (<?= $stars ?>)
                                </span>
                            </td>
                            <td style="max-width:300px;font-size:13px;">"<?= e($rev->comment() ?: 'No comment written') ?>"</td>
                            <td>
                                <?php if ($rev->isHidden()): ?>
                                    <span class="badge" style="background:#FEE2E2;color:#991B1B;">Hidden</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#D1FAE5;color:#065F46;">Visible</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <?php if ($rev->isHidden()): ?>
                                    <form method="POST" action="<?= e(url('/admin/reviews/' . $id . '/restore')) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#059669;border-color:#A7F3D0;">Unhide</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);" data-panel-toggle="hide-<?= $id ?>">Hide Review</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!$rev->isHidden()): ?>
                            <?= $this->partial('partials/reason-row', [
                                'id' => 'hide-' . $id, 'colspan' => 8, 'action' => url('/admin/reviews/' . $id . '/hide'),
                                'label' => 'Reason for hiding review #' . $id . ' (optional, kept in the audit log)',
                                'placeholder' => 'e.g. Offensive language', 'button' => 'Hide Review', 'buttonClass' => 'btn-danger',
                                'hint' => 'The review disappears from public lists but still counts in the technician rating.',
                            ]) ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <tr data-filter-empty hidden><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No reviews match your search.</td></tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
