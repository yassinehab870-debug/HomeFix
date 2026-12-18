<?php
/**
 * FR-4.4: service categories CRUD with technician supply coverage (Phase 1 layout).
 * Rename uses an inline edit row instead of prompt() (D14).
 *
 * @var App\Models\Category[] $categories
 */
$panel = old('panel');
$creating = $panel === 'create';
$icons = App\Models\Category::ICONS;
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('grid', 22) ?></span>
                Service Categories & Technician Supply (<?= count($categories) ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Add new categories, rename existing services, and toggle category visibility across the platform. A category in use can be disabled but not deleted.</p>
        </div>
    </div>

    <div class="dashboard-form-card" style="margin-bottom: 18px; padding: 18px 22px;">
        <form method="POST" action="<?= e(url('/admin/categories')) ?>" novalidate style="display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap;margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="panel" value="create">
            <div style="flex:1;min-width:220px;">
                <label class="form-label" for="cat-name" style="font-size:13px;">Add New Category <span class="required">*</span></label>
                <input type="text" id="cat-name" name="name" class="form-control<?= $creating ? invalid_class('name') : '' ?>" placeholder="e.g. Pest Control, Glass & Windows..." required maxlength="100" value="<?= e($creating ? old('name') : '') ?>">
                <?= $creating ? error_for('name') : '' ?>
            </div>
            <div style="flex:2;min-width:260px;">
                <label class="form-label" for="cat-desc" style="font-size:13px;">Short Description</label>
                <input type="text" id="cat-desc" name="description" class="form-control<?= $creating ? invalid_class('description') : '' ?>" placeholder="Shown on the landing page service card" maxlength="255" value="<?= e($creating ? old('description') : '') ?>">
                <?= $creating ? error_for('description') : '' ?>
            </div>
            <div style="min-width:180px;">
                <label class="form-label" for="cat-icon" style="font-size:13px;">Icon</label>
                <select id="cat-icon" name="icon" class="form-control<?= $creating ? invalid_class('icon') : '' ?>">
                    <?php foreach ($icons as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= ($creating ? old('icon', 'maintenance') : 'maintenance') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $creating ? error_for('icon') : '' ?>
            </div>
            <button type="submit" class="btn btn-secondary" style="font-size:13px;padding:9px 18px;margin-top:26px;">+ Add Category</button>
        </form>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table" id="categories-table">
            <thead>
                <tr>
                    <th style="width:60px;">#ID</th>
                    <th>Category Name</th>
                    <th>Supply / Coverage</th>
                    <th>Verified Pros</th>
                    <th>Requests</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($categories === []): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">No categories yet. Add the first one above.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $cat): ?>
                    <?php $id = (int) $cat->id(); $editing = $panel === 'edit-' . $id; ?>
                    <tr>
                        <td class="td-id">#<?= $id ?></td>
                        <td>
                            <strong style="font-size:15px;color:var(--text-primary);"><?= e($cat->name()) ?></strong>
                            <?php if ($cat->description()): ?><div style="font-size:12px;color:var(--text-muted);max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($cat->description()) ?>"><?= e($cat->description()) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size:15px;font-weight:700;color:var(--primary);"><?= $cat->technicianCount() ?></span>
                            <span style="font-size:12px;color:var(--text-secondary);">registered</span>
                            <?php if ($cat->technicianCount() >= 3): ?>
                                <span class="badge badge-completed" style="margin-left:8px;">High Supply</span>
                            <?php elseif ($cat->technicianCount() >= 1): ?>
                                <span class="badge badge-accepted" style="margin-left:8px;">Active</span>
                            <?php else: ?>
                                <span class="badge badge-pending" style="margin-left:8px;">Needs Recruiting</span>
                            <?php endif; ?>
                        </td>
                        <td><strong style="color:#059669;"><?= $cat->verifiedCount() ?></strong> verified</td>
                        <td><strong><?= $cat->requestCount() ?></strong> total</td>
                        <td>
                            <?php if ($cat->isActive()): ?>
                                <span class="badge" style="background:#D1FAE5;color:#065F46;">Active</span>
                            <?php else: ?>
                                <span class="badge" style="background:#F3F4F6;color:#6B7280;">Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" data-panel-toggle="edit-<?= $id ?>">Rename</button>
                                <form method="POST" action="<?= e(url('/admin/categories/' . $id . '/toggle')) ?>" style="margin:0;"<?= $cat->isActive() ? ' data-confirm="Disable ' . e($cat->name()) . '? It will disappear from new request forms and technician signup."' : '' ?>>
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;<?= $cat->isActive() ? 'color:var(--danger);border-color:var(--danger-border);' : 'color:#059669;border-color:#A7F3D0;' ?>">
                                        <?= $cat->isActive() ? 'Disable' : 'Enable' ?>
                                    </button>
                                </form>
                                <?php if ($cat->isInUse()): ?>
                                    <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" disabled title="In use by technicians or requests: disable it instead">Delete</button>
                                <?php else: ?>
                                    <form method="POST" action="<?= e(url('/admin/categories/' . $id . '/delete')) ?>" style="margin:0;" data-confirm="Delete the unused category <?= e($cat->name()) ?>? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <tr class="panel-row" id="edit-<?= $id ?>" data-panel <?= $editing ? '' : 'hidden' ?>>
                        <td colspan="7" style="background: var(--bg-surface-alt);">
                            <form method="POST" action="<?= e(url('/admin/categories/' . $id . '/update')) ?>" novalidate style="display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap;margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="panel" value="edit-<?= $id ?>">
                                <div style="flex:1;min-width:200px;">
                                    <label class="form-label" for="edit-<?= $id ?>-name" style="font-size:13px;">Name <span class="required">*</span></label>
                                    <input type="text" id="edit-<?= $id ?>-name" name="name" class="form-control<?= $editing ? invalid_class('name') : '' ?>" required maxlength="100" value="<?= e($editing ? old('name') : $cat->name()) ?>">
                                    <?= $editing ? error_for('name') : '' ?>
                                </div>
                                <div style="flex:2;min-width:240px;">
                                    <label class="form-label" for="edit-<?= $id ?>-desc" style="font-size:13px;">Description</label>
                                    <input type="text" id="edit-<?= $id ?>-desc" name="description" class="form-control<?= $editing ? invalid_class('description') : '' ?>" maxlength="255" value="<?= e($editing ? old('description') : (string) $cat->description()) ?>">
                                    <?= $editing ? error_for('description') : '' ?>
                                </div>
                                <div style="min-width:170px;">
                                    <label class="form-label" for="edit-<?= $id ?>-icon" style="font-size:13px;">Icon</label>
                                    <select id="edit-<?= $id ?>-icon" name="icon" class="form-control">
                                        <?php $currentIcon = $editing ? old('icon', $cat->icon()) : $cat->icon(); ?>
                                        <?php foreach ($icons as $key => $label): ?>
                                            <option value="<?= e($key) ?>"<?= $currentIcon === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div style="display:flex;gap:8px;margin-top:26px;">
                                    <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                                    <button type="submit" class="btn btn-secondary btn-sm">Save Category</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
