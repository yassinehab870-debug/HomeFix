<?php
/**
 * FR-3.1 / FR-3.2: open requests in the technician's specialty with Negotiate and Accept-budget panels.
 *
 * @var App\Models\TechnicianProfile $profile
 * @var App\Models\ServiceRequest[] $requests
 * @var string $area
 */
$specialty = $profile->categoryName() ?? 'your specialty';
$verified = $profile->isVerified();
$openPanel = old('panel');
?>
<?= $this->partial('partials/verification-banner', ['profile' => $profile]) ?>

<section id="available-jobs" style="margin-bottom: 36px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('tool', 22) ?></span>
                Available Requests in <?= e($specialty) ?> (<?= count($requests) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                Open repair requests posted by customers in your specialty. Negotiate a price &amp; time, or accept their budget directly.
            </p>
        </div>
        <form method="GET" action="<?= e(url('/technician/requests')) ?>" class="table-filter-bar" role="search">
            <input type="search" name="area" class="filter-input" placeholder="Filter by area, e.g. Maadi" maxlength="100" value="<?= e($area) ?>" aria-label="Filter by area">
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
            <?php if ($area !== ''): ?><a href="<?= e(url('/technician/requests')) ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
        </form>
    </div>

    <?php if ($requests === []): ?>
        <div class="empty-state">
            <h3><?= $area !== '' ? 'No open requests in “' . e($area) . '”' : 'No open requests right now' ?></h3>
            <p>New <?= e($specialty) ?> requests appear here as soon as customers post them.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($requests as $req): ?>
        <?php
        $rid = (int) $req->id();
        $hasOffer = $req->myOfferStatus() === 'pending';
        ?>
        <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 22px 26px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span class="td-id">#<?= $rid ?></span>
                        <span class="badge badge-pending">Open</span>
                        <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--secondary);"></span> <?= e($req->categoryName()) ?></span>
                        <?php if ($req->urgency() === 'Emergency'): ?>
                            <span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span>
                        <?php elseif ($req->urgency() === 'Today'): ?>
                            <span style="color:var(--accent);font-size:12px;font-weight:700;">⚡ Today</span>
                        <?php endif; ?>
                    </div>
                    <h3 style="font-size: 17px; font-weight: 700; margin: 8px 0 4px 0; color: var(--text-primary);"><?= e($req->title()) ?></h3>
                    <p style="font-size: 13px; color: var(--text-secondary); margin: 0; max-width: 700px; line-height: 1.5;"><?= nl2br(e($req->description())) ?></p>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px; display:flex; gap:14px; flex-wrap:wrap;">
                        <span>📍 <strong><?= e($req->district() ?: 'General Area') ?></strong></span>
                        <span>⏱ Preferred: <?= e($req->preferredTime() ?: 'Flexible') ?></span>
                        <?php if ($req->budget() !== null): ?><span>💰 Budget: <strong><?= e(egp($req->budget())) ?></strong></span><?php endif; ?>
                        <span>📋 <?= $req->totalOffers() ?> offer(s) received</span>
                        <span>📅 <?= e(date('M d, Y', strtotime((string) $req->createdAt()))) ?></span>
                    </div>
                    <?= $this->partial('partials/photo-strip', ['photos' => $req->attachments()]) ?>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <?php if ($hasOffer): ?>
                        <span class="verify-pill info">Your offer: <?= e(egp($req->myOfferPrice())) ?></span>
                        <a href="<?= e(url('/technician/offers')) ?>" class="btn btn-outline btn-sm">Manage Offer</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-sm" data-panel-toggle="negotiate-<?= $rid ?>" data-panel-group="req-<?= $rid ?>"
                            <?= $verified ? '' : 'disabled title="Verification required"' ?> style="display:inline-flex;align-items:center;gap:6px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            Negotiate
                        </button>
                        <?php if ($req->budget() !== null && $req->budget() >= 1): ?>
                            <button type="button" class="btn btn-sm" data-panel-toggle="accept-<?= $rid ?>" data-panel-group="req-<?= $rid ?>"
                                <?= $verified ? '' : 'disabled title="Verification required"' ?>
                                style="display:inline-flex;align-items:center;gap:6px;background:#10B981;border:1px solid #059669;color:#fff;padding:8px 18px;border-radius:8px;font-weight:600;font-size:13px;cursor:pointer;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Accept Budget
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$hasOffer && $verified): ?>
                <form method="POST" action="<?= e(url('/technician/requests/' . $rid . '/offers')) ?>" novalidate
                      id="negotiate-<?= $rid ?>" data-panel <?= $openPanel === 'negotiate-' . $rid ? '' : 'hidden' ?>
                      style="margin-top: 16px; padding: 18px 20px; background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: 10px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="panel" value="negotiate-<?= $rid ?>">
                    <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 4px 0; color: var(--text-primary);">💬 Negotiate on Request #<?= $rid ?></h4>
                    <p style="font-size:13px;color:var(--text-secondary);margin:0 0 14px 0;">Propose your own price and time. The customer compares offers and accepts the one that suits them.</p>
                    <?= $this->partial('partials/offer-fields', ['prefix' => 'neg-' . $rid, 'active' => $openPanel === 'negotiate-' . $rid, 'offer' => null]) ?>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 14px;">
                        <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                        <button type="submit" class="btn btn-secondary btn-sm" style="display:inline-flex;align-items:center;gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                            Send Offer to Customer
                        </button>
                    </div>
                </form>

                <?php if ($req->budget() !== null && $req->budget() >= 1): ?>
                    <form method="POST" action="<?= e(url('/technician/requests/' . $rid . '/offers')) ?>" novalidate
                          id="accept-<?= $rid ?>" data-panel <?= $openPanel === 'accept-' . $rid ? '' : 'hidden' ?>
                          style="margin-top: 16px; padding: 18px 20px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="panel" value="accept-<?= $rid ?>">
                        <input type="hidden" name="mode" value="budget">
                        <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 4px 0; color: #065f46;">✅ Accept Budget — Request #<?= $rid ?></h4>
                        <p style="font-size:13px;color:#047857;margin:0 0 14px 0;">
                            You are offering to do this job at the customer's posted budget of <strong><?= e(egp($req->budget())) ?></strong>. Confirm your availability time below.
                        </p>
                        <?= $this->partial('partials/offer-fields', ['prefix' => 'acc-' . $rid, 'active' => $openPanel === 'accept-' . $rid, 'offer' => null, 'withPrice' => false]) ?>
                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 14px;">
                            <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                            <button type="submit" style="background:#10B981;border:1px solid #059669;color:#fff;display:inline-flex;align-items:center;gap:6px;padding:8px 18px;border-radius:8px;font-weight:600;font-size:13px;cursor:pointer;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Confirm at <?= e(egp($req->budget())) ?>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
