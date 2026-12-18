<?php
/**
 * FR-3.2: the technician's offers; pending ones can be edited or withdrawn while the request is open.
 *
 * @var App\Models\TechnicianProfile $profile
 * @var App\Models\Offer[] $offers
 */
$openPanel = old('panel');
$labels = ['pending' => 'Awaiting decision', 'accepted' => 'Accepted', 'rejected' => 'Not selected', 'withdrawn' => 'Withdrawn'];
$badges = ['pending' => 'pending', 'accepted' => 'completed', 'rejected' => 'cancelled', 'withdrawn' => 'cancelled'];
?>
<?= $this->partial('partials/verification-banner', ['profile' => $profile]) ?>

<section style="margin-bottom: 36px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('tag', 22) ?></span>
                My Offers (<?= count($offers) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Change or withdraw an offer while the customer is still deciding. Accepted offers move to Active Jobs.</p>
        </div>
        <a href="<?= e(url('/technician/requests')) ?>" class="btn btn-primary btn-sm"><?= icon('search', 16) ?> Find Work</a>
    </div>

    <?php if ($offers === []): ?>
        <div class="empty-state">
            <h3>No offers yet</h3>
            <p>Browse open requests in your specialty and send your first price offer.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($offers as $offer): ?>
        <?php $oid = (int) $offer->id(); ?>
        <div class="dashboard-form-card" style="margin-bottom: 16px; padding: 18px 22px; border-left: 3px solid <?= $offer->isPending() ? 'var(--secondary)' : ($offer->status() === 'accepted' ? 'var(--success)' : 'var(--border-color)') ?>;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
                <div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="td-id">#<?= (int) $offer->requestId() ?></span>
                        <span class="badge badge-<?= e($badges[$offer->status()] ?? 'pending') ?>"><?= e($labels[$offer->status()] ?? $offer->status()) ?></span>
                        <?php if ($offer->categoryName()): ?><span class="td-category"><?= e($offer->categoryName()) ?></span><?php endif; ?>
                        <?php if ($offer->isPending() && $offer->requestStatus() !== 'pending'): ?><span style="font-size:12px;color:var(--text-muted);">Request <?= e(mb_strtolower(status_label((string) $offer->requestStatus()))) ?></span><?php endif; ?>
                    </div>
                    <h3 style="font-size:16px;font-weight:700;margin-top:6px;color:var(--text-primary);"><?= e($offer->requestTitle()) ?></h3>
                    <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;">
                        💰 <strong style="color:var(--primary);"><?= e(egp($offer->price())) ?></strong>
                        · ⏱ <?= e($offer->eta()) ?>
                        <?php if ($offer->includesMaterials()): ?> · 🧰 Materials included<?php endif; ?>
                        <?php if ($offer->requestBudget() !== null): ?> · Customer budget: <?= e(egp($offer->requestBudget())) ?><?php endif; ?>
                    </div>
                    <?php if ($offer->note()): ?><div style="font-size:12px;color:var(--text-muted);margin-top:2px;">💬 <?= e($offer->note()) ?></div><?php endif; ?>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <?php if ($offer->isEditable()): ?>
                        <?php if ($profile->isVerified()): ?>
                            <button type="button" class="btn btn-outline btn-sm" data-panel-toggle="edit-<?= $oid ?>">Edit</button>
                        <?php endif; ?>
                        <form method="POST" action="<?= e(url('/technician/offers/' . $oid . '/withdraw')) ?>" data-confirm="Withdraw your offer on this request? The customer will be notified.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--danger-border);">Withdraw</button>
                        </form>
                    <?php elseif ($offer->status() === 'accepted'): ?>
                        <a href="<?= e(url('/technician/jobs')) ?>" class="btn btn-outline btn-sm">Go to Active Jobs</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($offer->isEditable() && $profile->isVerified()): ?>
                <form method="POST" action="<?= e(url('/technician/offers/' . $oid)) ?>" novalidate id="edit-<?= $oid ?>" data-panel <?= $openPanel === 'edit-' . $oid ? '' : 'hidden' ?>
                      style="margin-top: 14px; padding: 18px 20px; background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: 10px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="panel" value="edit-<?= $oid ?>">
                    <?= $this->partial('partials/offer-fields', ['prefix' => 'edit-' . $oid, 'active' => $openPanel === 'edit-' . $oid, 'offer' => $offer]) ?>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 14px;">
                        <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                        <button type="submit" class="btn btn-secondary btn-sm">Save Offer</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
