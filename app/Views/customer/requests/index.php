<?php /** @var App\Models\ServiceRequest[] $requests */ ?>
<section class="my-requests-section">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('requests', 22) ?></span>
                My Service Requests
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Track status, view offers, accept technicians, and leave reviews.</p>
        </div>
        <div class="table-filter-bar">
            <input type="search" class="filter-input" placeholder="Search my requests..." aria-label="Search my requests" data-filter-input="#request-list > [data-filter-item]">
            <a href="<?= e(url('/customer/requests/new')) ?>" class="btn btn-primary btn-sm"><?= icon('plus', 16) ?> New Request</a>
        </div>
    </div>

    <?php if ($requests === []): ?>
        <div class="empty-state">
            <h3>No service requests yet</h3>
            <p>Describe your first home repair and certified technicians will send you price offers.</p>
            <a href="<?= e(url('/customer/requests/new')) ?>" class="btn btn-accent" style="margin-top:14px;"><?= icon('plus', 18) ?> Submit a Request</a>
        </div>
    <?php else: ?>
        <div id="request-list">
            <?php foreach ($requests as $request): ?>
                <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 20px 24px;" data-filter-item>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
                        <div>
                            <?= $this->partial('partials/request-summary', ['request' => $request, 'truncate' => true]) ?>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <?php if ($request->status() === 'pending' && $request->pendingOffers() > 0): ?>
                                <span class="verify-pill info" title="Offers waiting for your decision">📋 <?= $request->pendingOffers() ?> offer<?= $request->pendingOffers() === 1 ? '' : 's' ?></span>
                            <?php endif; ?>
                            <?php if ($request->status() === 'completed' && $request->reviewId() === null): ?>
                                <span class="verify-pill pending">⭐ Awaiting your review</span>
                            <?php endif; ?>
                            <a href="<?= e(url('/customer/requests/' . $request->id())) ?>" class="btn btn-outline btn-sm">View Details</a>
                        </div>
                    </div>
                    <?php if ($request->technicianName() !== null && $request->isAssigned()): ?>
                        <div style="font-size:12px;color:var(--text-secondary);margin-top:10px;">🔧 Assigned to <strong><?= e($request->technicianName()) ?></strong></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="empty-state" data-filter-empty hidden>
                <h3>No matching requests</h3>
                <p>Try a different search term.</p>
            </div>
        </div>
    <?php endif; ?>
</section>
