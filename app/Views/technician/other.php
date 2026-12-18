<?php
/**
 * FR-3.1: open requests outside the technician's specialty, read-only.
 *
 * @var App\Models\TechnicianProfile $profile
 * @var App\Models\ServiceRequest[] $requests
 */
?>
<section style="margin-bottom: 24px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('grid', 22) ?></span>
                Open Requests in Other Specialties
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Requests outside your registered specialty (<?= e($profile->categoryName() ?? '') ?>). Per platform rules, offers cannot be submitted outside your certified specialty.</p>
        </div>
    </div>

    <div class="dashboard-form-card" style="padding: 0; overflow-x: auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Specialty</th>
                    <th>Problem Title</th>
                    <th>District</th>
                    <th>Urgency</th>
                    <th>Budget</th>
                    <th>Posted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td class="td-id">#<?= (int) $req->id() ?></td>
                        <td><span class="td-category"><?= e($req->categoryName()) ?></span></td>
                        <td><strong><?= e($req->title()) ?></strong></td>
                        <td><?= e($req->district() ?: '—') ?></td>
                        <td><?= e($req->urgency()) ?></td>
                        <td><?= $req->budget() !== null ? e(egp($req->budget())) : '—' ?></td>
                        <td><?= e(date('M d, Y', strtotime((string) $req->createdAt()))) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($requests === []): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No open requests in other specialties.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
