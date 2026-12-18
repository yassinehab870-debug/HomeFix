<?php
/**
 * FR-4.2 / FR-4.3: technician verification and account moderation (Phase 1 table layout).
 *
 * @var array<int, array{user: App\Models\User, profile: App\Models\TechnicianProfile, offers: int}> $technicians
 */
$pending = count(array_filter($technicians, static fn (array $t): bool => !$t['profile']->isVerified() && $t['user']->isActive()));
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('tool', 22) ?></span>
                Technician Verification & Account Moderation (<?= count($technicians) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                Verify credentials to allow offer submissions, view ratings, and suspend or reactivate technician profiles.
                <?php if ($pending > 0): ?><strong style="color: var(--warning);"><?= $pending ?> waiting for verification.</strong><?php endif; ?>
            </p>
        </div>
        <div class="table-filter-bar">
            <input type="search" class="filter-input" placeholder="Search technicians (name, specialty, phone)..." aria-label="Search technicians" data-filter-input="#tech-table tbody tr[data-row]">
        </div>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table data-table-compact" id="tech-table">
            <thead>
                <tr>
                    <th style="width:60px;">#ID</th>
                    <th>Technician</th>
                    <th>Specialty & Area</th>
                    <th>Experience & Bio</th>
                    <th>Performance</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($technicians === []): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">No technicians registered.</td></tr>
                <?php endif; ?>
                <?php foreach ($technicians as $row): ?>
                    <?php $t = $row['user']; $p = $row['profile']; $id = (int) $t->id(); ?>
                    <tr data-row>
                        <td class="td-id">#<?= $id ?></td>
                        <td>
                            <div style="font-weight:700;color:var(--text-primary);"><?= e($t->fullName()) ?></div>
                            <div style="font-size:12px;color:var(--text-secondary);"><?= e($t->email()) ?></div>
                            <?php if ($t->phone()): ?><div style="font-size:12px;color:var(--secondary);font-weight:600;">📞 <?= e($t->phone()) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);"></span> <?= e($p->categoryName()) ?></span>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">📍 <?= e($p->serviceArea() ?: 'All districts') ?></div>
                        </td>
                        <td>
                            <div style="font-size:13px;font-weight:600;"><?= $p->experienceYears() ?> year(s) exp</div>
                            <?php if ($p->bio()): ?>
                                <div style="font-size:12px;color:var(--text-secondary);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($p->bio()) ?>">
                                    "<?= e($p->bio()) ?>"
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#D97706;">⭐ <?= e($p->ratingAvg() === null ? 'New' : number_format($p->ratingAvg(), 1)) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= $p->completedJobs() ?> completed · <?= (int) $row['offers'] ?> offers</div>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;align-items:flex-start;gap:6px;">
                                <?php if ($p->isVerified()): ?>
                                    <span class="badge" style="background:#D1FAE5;color:#065F46;border:1px solid #A7F3D0;" title="<?= $p->verifiedAt() ? e('Verified since ' . date('M d, Y', (int) strtotime($p->verifiedAt()))) : 'Verified' ?>">✓ Verified</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;">⏳ Pending</span>
                                <?php endif; ?>
                                <?php if ($t->isActive()): ?>
                                    <span class="badge badge-accepted">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-cancelled" style="background:#FEE2E2;color:#991B1B;">Suspended</span>
                                <?php endif; ?>
                                <?php
                                $idPhotos = array_filter([
                                    'Front' => $p->idFrontPath(),
                                    'Back'  => $p->idBackPath(),
                                ], static fn (?string $path): bool => $path !== null && $path !== '');
                                ?>
                                <?php if ($idPhotos !== []): ?>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:2px;">
                                        <?php foreach ($idPhotos as $side => $fileName): ?>
                                            <?php $src = asset(App\Services\UploadService::technicianIdPublicPath($fileName)); ?>
                                            <a href="<?= e($src) ?>" target="_blank" rel="noopener" title="Inspect National ID (<?= e($side) ?>)" style="display:inline-flex;flex-direction:column;align-items:center;gap:2px;padding:3px;border:1px solid var(--border-color);border-radius:6px;background:var(--bg-surface-alt);text-decoration:none;font-size:10px;font-weight:600;color:var(--secondary);">
                                                <img src="<?= e($src) ?>" alt="National ID <?= e($side) ?>" loading="lazy" style="width:48px;height:34px;object-fit:cover;border-radius:4px;display:block;">
                                                <span>ID <?= e($side) ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <div style="display:inline-flex;flex-direction:column;align-items:stretch;gap:6px;">
                                <?php if ($p->isVerified()): ?>
                                    <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#92400E;border-color:#FDE68A;" title="Revoke verification" data-panel-toggle="revoke-<?= $id ?>" data-panel-group="tech-<?= $id ?>">Revoke</button>
                                <?php else: ?>
                                    <form method="POST" action="<?= e(url('/admin/technicians/' . $id . '/verify')) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm" style="font-size:11px;padding:4px 10px;background:#10B981;border-color:#059669;" title="Approve and verify technician">Verify</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($t->isActive()): ?>
                                    <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);" data-panel-toggle="suspend-<?= $id ?>" data-panel-group="tech-<?= $id ?>">Suspend</button>
                                <?php else: ?>
                                    <form method="POST" action="<?= e(url('/admin/users/' . $id . '/reactivate')) ?>" style="margin:0;" data-confirm="Reactivate technician #<?= $id ?>? They will be able to sign in again.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#059669;border-color:#A7F3D0;">Reactivate</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php if ($p->isVerified()): ?>
                        <?= $this->partial('partials/reason-row', [
                            'id' => 'revoke-' . $id, 'colspan' => 7, 'action' => url('/admin/technicians/' . $id . '/revoke'),
                            'label' => 'Reason for revoking ' . $t->fullName() . "'s verification (optional, sent to the technician)",
                            'placeholder' => 'e.g. Expired trade licence', 'button' => 'Revoke Verification', 'buttonClass' => 'btn-outline',
                            'buttonStyle' => 'color:#92400E;border-color:#FDE68A;',
                        ]) ?>
                    <?php endif; ?>
                    <?php if ($t->isActive()): ?>
                        <?= $this->partial('partials/reason-row', [
                            'id' => 'suspend-' . $id, 'colspan' => 7, 'action' => url('/admin/users/' . $id . '/suspend'),
                            'label' => 'Reason for suspending ' . $t->fullName() . ' (optional, kept in the audit log)',
                            'placeholder' => 'e.g. Repeated no-shows reported by customers', 'button' => 'Suspend Account',
                            'buttonClass' => 'btn-danger', 'hint' => 'The technician is signed out on their next page load and cannot sign in until reactivated.',
                        ]) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr data-filter-empty hidden><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">No technicians match your search.</td></tr>
            </tbody>
        </table>
    </div>
</section>
