<?php
/**
 * FR-4.6 Menu Manager: the dashboards' navigation is read from menu_items, a table whose
 * parent_id points back at menu_items (self reference). Admins add, edit, reorder, hide and
 * delete entries here; the change is live on the next page load.
 *
 * @var App\Models\MenuItem[] $tree
 * @var array<int, array{item: App\Models\MenuItem, level: int}> $options
 * @var array<int, int[]> $blocked
 */
$panel = old('panel');
$creating = $panel === 'create';
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('menu', 22) ?></span>
                Menu Manager (<?= count($options) ?> items)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                Build each role's navigation bar. An item without a route is a dropdown heading; pick a parent to nest an item under it (up to <?= App\Services\MenuManagerService::MAX_LEVELS ?> levels).
                An item can never be moved under itself or one of its own sub-items.
            </p>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-panel-toggle="create"><?= icon('plus', 16) ?> Add Menu Item</button>
    </div>

    <form method="POST" action="<?= e(url('/admin/menu')) ?>" novalidate id="create" data-panel <?= $creating ? '' : 'hidden' ?>
          class="dashboard-form-card" style="margin-bottom: 18px; padding: 18px 22px;">
        <?= csrf_field() ?>
        <input type="hidden" name="panel" value="create">
        <?= $this->partial('admin/partials/menu-fields', [
            'prefix' => 'create', 'item' => null, 'useOld' => $creating, 'options' => $options, 'blocked' => [],
        ]) ?>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px;">
            <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
            <button type="submit" class="btn btn-secondary btn-sm">+ Add Menu Item</button>
        </div>
    </form>

    <div class="data-table-wrapper">
        <table class="data-table" id="menu-table">
            <thead>
                <tr>
                    <th style="width:60px;">#ID</th>
                    <th>Item</th>
                    <th>Route</th>
                    <th>Menu</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tree === []): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">The menu is empty. Add the first item above.</td></tr>
                <?php else: ?>
                    <?= $this->partial('admin/partials/menu-rows', [
                        'nodes' => $tree, 'level' => 1, 'options' => $options, 'blocked' => $blocked, 'panel' => $panel,
                    ]) ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
