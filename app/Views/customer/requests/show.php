<?php
/**
 * Request detail: photos, assigned technician, offers (sortable, Strategy), accept, cancel, review.
 *
 * @var App\Models\ServiceRequest $request
 * @var App\Models\Offer[] $offers
 * @var string $sort
 * @var array<string, string> $sortOptions
 * @var App\Models\Review|null $review
 */
$id = (int) $request->id();
$pendingOffers = array_values(array_filter($offers, static fn ($o): bool => $o->isPending()));
$acceptedOffer = null;
foreach ($offers as $o) {
    if ($o->status() === 'accepted') {
        $acceptedOffer = $o;
    }
}
$ratingValue = (int) old('rating', $review !== null ? (string) $review->rating() : '0');
?>
<div style="margin-bottom:16px;">
    <a href="<?= e(url('/customer/requests')) ?>" style="font-size:13px;font-weight:600;color:var(--secondary);">← Back to My Requests</a>
</div>

<section class="dashboard-form-card" style="padding: 22px 26px;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
        <div>
            <?= $this->partial('partials/request-summary', ['request' => $request]) ?>
            <?php if ($request->locationDetails()): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">🏠 <?= e($request->locationDetails()) ?></div>
            <?php endif; ?>
            <?php if ($request->status() === 'cancelled' && $request->cancelReason()): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">Reason: <?= e($request->cancelReason()) ?></div>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if ($request->isEditable()): ?>
                <a href="<?= e(url('/customer/requests/' . $id . '/edit')) ?>" class="btn btn-outline btn-sm">Edit</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($request->attachments() !== []): ?>
        <div class="photo-grid" style="margin-top:14px;">
            <?php foreach ($request->attachments() as $photo): ?>
                <a class="photo-thumb" href="<?= e(asset(App\Services\UploadService::publicPath($photo->filePath()))) ?>" target="_blank" rel="noopener">
                    <img src="<?= e(asset(App\Services\UploadService::publicPath($photo->filePath()))) ?>" alt="<?= e($photo->originalName()) ?>" loading="lazy">
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($request->isAssigned() && $request->technicianName() !== null): ?>
        <div style="background:var(--bg-surface-alt);border:1px solid var(--border-color);border-radius:10px;padding:12px 16px;margin-top:14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <div class="user-avatar" style="width:36px;height:36px;font-size:14px;background:var(--secondary-soft);color:var(--secondary);"><?= e(mb_strtoupper(mb_substr($request->technicianName(), 0, 1))) ?></div>
            <div>
                <div style="font-weight:700;font-size:14px;color:var(--text-primary);"><?= e($request->technicianName()) ?></div>
                <div style="font-size:12px;color:var(--text-secondary);">📞 <?= e($request->technicianPhone() ?? '—') ?> · <?= e($request->technicianSpecialty() ?? '') ?></div>
            </div>
            <?php if ($acceptedOffer !== null): ?>
                <div style="margin-left:auto;font-size:13px;color:var(--text-secondary);">
                    💰 <strong style="color:var(--primary);"><?= e(egp($acceptedOffer->price())) ?></strong> · ⏱ <?= e($acceptedOffer->eta()) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($request->status() === 'pending'): ?>
        <div style="margin-top:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                <div style="font-weight:700;font-size:14px;color:var(--text-primary);">📋 <?= count($pendingOffers) ?> Offer(s) Received</div>
                <?php if (count($pendingOffers) > 1): ?>
                    <form method="GET" action="<?= e(url('/customer/requests/' . $id)) ?>" style="display:flex;align-items:center;gap:8px;">
                        <label for="sort" style="font-size:12px;font-weight:700;color:var(--text-muted);">Sort by</label>
                        <select id="sort" name="sort" class="filter-input" style="width:auto;" data-autosubmit>
                            <?php foreach ($sortOptions as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-outline btn-sm">Apply</button></noscript>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($pendingOffers === []): ?>
                <p style="font-size:13px;color:var(--text-secondary);">No offers yet. Technicians in this category have been notified and will send their prices soon.</p>
            <?php endif; ?>

            <div class="offers-list">
                <?php foreach ($pendingOffers as $offer): ?>
                    <div class="dashboard-form-card" style="padding:14px 18px;margin-bottom:10px;border-left:3px solid var(--secondary);">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                            <div>
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <strong style="font-size:14px;"><?= e($offer->technicianName()) ?></strong>
                                    <?php if ($offer->technicianVerified()): ?><span style="background:var(--success-bg);color:var(--success);font-size:10px;padding:2px 6px;border-radius:4px;font-weight:700;">✓ Verified</span><?php endif; ?>
                                    <span style="font-size:12px;color:var(--text-muted);">⭐ <?= e($offer->ratingLabel()) ?> · <?= $offer->completedJobs() ?> <?= $offer->completedJobs() === 1 ? 'job' : 'jobs' ?></span>
                                </div>
                                <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;">
                                    💰 <strong style="color:var(--primary);"><?= e(egp($offer->price())) ?></strong>
                                    · ⏱ <?= e($offer->eta()) ?>
                                    <?php if ($offer->includesMaterials()): ?> · 🧰 Materials included<?php endif; ?>
                                </div>
                                <?php if ($offer->note()): ?><div style="font-size:12px;color:var(--text-muted);margin-top:2px;">💬 <?= e($offer->note()) ?></div><?php endif; ?>
                            </div>
                            <form method="POST" action="<?= e(url('/customer/requests/' . $id . '/offers/' . $offer->id() . '/accept')) ?>"
                                  data-confirm="<?= e('Accept offer from ' . $offer->technicianName() . ' for ' . egp($offer->price()) . '? All other offers will be declined.') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-accept" style="font-size:12px;padding:6px 14px;">Accept Offer</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($request->status() === 'completed'): ?>
        <form method="POST" action="<?= e(url('/customer/requests/' . $id . '/review')) ?>" novalidate
              style="margin-top:14px;background:var(--bg-surface-alt);border:1px solid var(--border-color);border-radius:10px;padding:14px 18px;">
            <?= csrf_field() ?>
            <div style="font-weight:700;font-size:14px;margin-bottom:8px;">⭐ <?= $review === null ? 'Rate This Service' : 'Your Review' ?></div>
            <?php if ($review !== null && $review->isHidden()): ?>
                <p style="font-size:12px;color:var(--text-muted);margin-bottom:8px;">This review was hidden by a moderator and is not shown publicly.</p>
            <?php endif; ?>
            <fieldset class="star-input" aria-label="Rating">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <input type="radio" id="star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $ratingValue === $s ? 'checked' : '' ?>>
                    <label for="star-<?= $s ?>" title="<?= $s ?> star<?= $s === 1 ? '' : 's' ?>">★</label>
                <?php endfor; ?>
            </fieldset>
            <?= error_for('rating') ?>
            <textarea class="form-control<?= invalid_class('comment') ?>" name="comment" placeholder="Optional: Tell us about your experience..." rows="2" maxlength="1000" style="margin:8px 0;"><?= e(old('comment', $review?->comment() ?? '')) ?></textarea>
            <?= error_for('comment') ?>
            <button type="submit" class="btn btn-primary btn-sm"><?= $review === null ? 'Submit Review' : 'Update Review' ?></button>
        </form>
    <?php endif; ?>

    <?php if ($request->isCancellable()): ?>
        <form method="POST" action="<?= e(url('/customer/requests/' . $id . '/cancel')) ?>"
              data-confirm="Cancel this request? Technicians who sent offers will be notified. This cannot be undone."
              style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border-color);display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <?= csrf_field() ?>
            <input type="text" name="cancel_reason" class="form-control" maxlength="500" placeholder="Reason for cancelling (optional)" style="flex:1;min-width:220px;" aria-label="Reason for cancelling">
            <button type="submit" class="btn btn-outline" style="font-size:12px;padding:6px 14px;color:var(--danger);border-color:var(--danger-border);">Cancel Request</button>
        </form>
    <?php endif; ?>
</section>
