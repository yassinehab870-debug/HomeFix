<?php
/**
 * Recursive Menu Manager rows: each item renders its children one level deeper
 * (the same self-reference the live menu uses).
 *
 * @var App\Models\MenuItem[] $nodes  @var int $level
 * @var array<int, array{item: App\Models\MenuItem, level: int}> $options
 * @var array<int, int[]> $blocked  @var string $panel
 */
$roleNames = ['' => 'All roles', 1 => 'Customer', 2 => 'Technician', 3 => 'Admin'];
$roleBadges = ['' => 'badge-completed', 1 => 'badge-accepted', 2 => 'badge-in_progress', 3 => 'badge-pending'];
?>
<?php foreach ($nodes as $index => $node): ?>
    <?php $id = (int) $node->id(); $editing = $panel === 'edit-' . $id; ?>
    <tr<?= $node->isEnabled() ? '' : ' style="opacity:0.6;"' ?>>
        <td class="td-id">#<?= $id ?></td>
        <td>
            <div style="display:flex;align-items:center;gap:8px;padding-left:<?= ($level - 1) * 26 ?>px;">
                <?php if ($level > 1): ?><span style="color:var(--text-muted);" aria-hidden="true">└</span><?php endif; ?>
                <span style="color:var(--secondary);display:inline-flex;"><?= icon($node->icon()) ?></span>
                <strong style="color:var(--text-primary);"><?= e($node->label()) ?></strong>
                <?php if ($node->route() === null): ?><span style="font-size:11px;color:var(--text-muted);">(dropdown heading)</span><?php endif; ?>
            </div>
        </td>
        <td><?= $node->route() !== null ? '<code style="font-size:12px;">' . e($node->route()) . '</code>' : '<span style="color:var(--text-muted);">—</span>' ?></td>
        <td><span class="badge <?= e($roleBadges[$node->roleId() ?? ''] ?? 'badge-pending') ?>"><?= e($roleNames[$node->roleId() ?? ''] ?? '?') ?></span></td>
        <td><?= $node->sortOrder() ?></td>
        <td>
            <?php if ($node->isEnabled()): ?>
                <span class="badge" style="background:#D1FAE5;color:#065F46;">Shown</span>
            <?php else: ?>
                <span class="badge" style="background:#F3F4F6;color:#6B7280;">Hidden</span>
            <?php endif; ?>
        </td>
        <td style="text-align:right;">
            <div style="display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;justify-content:flex-end;">
                <?php foreach (['up' => '↑', 'down' => '↓'] as $direction => $arrow): ?>
                    <form method="POST" action="<?= e(url('/admin/menu/' . $id . '/move')) ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direction" value="<?= $direction ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" title="Move <?= $direction ?>" aria-label="Move <?= e($node->label()) ?> <?= $direction ?>"><?= $arrow ?></button>
                    </form>
                <?php endforeach; ?>
                <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" data-panel-toggle="edit-<?= $id ?>">Edit</button>
                <form method="POST" action="<?= e(url('/admin/menu/' . $id . '/toggle')) ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;<?= $node->isEnabled() ? 'color:var(--danger);border-color:var(--danger-border);' : 'color:#059669;border-color:#A7F3D0;' ?>"><?= $node->isEnabled() ? 'Hide' : 'Show' ?></button>
                </form>
                <?php if ($node->hasChildren()): ?>
                    <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" disabled title="Move or delete its sub-items first">Delete</button>
                <?php else: ?>
                    <form method="POST" action="<?= e(url('/admin/menu/' . $id . '/delete')) ?>" style="margin:0;" data-confirm="Delete the menu item &quot;<?= e($node->label()) ?>&quot;? This cannot be undone.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <tr class="panel-row" id="edit-<?= $id ?>" data-panel <?= $editing ? '' : 'hidden' ?>>
        <td colspan="7" style="background: var(--bg-surface-alt);">
            <form method="POST" action="<?= e(url('/admin/menu/' . $id . '/update')) ?>" novalidate style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="panel" value="edit-<?= $id ?>">
                <?= $this->partial('admin/partials/menu-fields', [
                    'prefix' => 'edit-' . $id, 'item' => $node, 'useOld' => $editing, 'options' => $options, 'blocked' => $blocked[$id] ?? [$id],
                ]) ?>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px;">
                    <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                    <button type="submit" class="btn btn-secondary btn-sm">Save Item</button>
                </div>
            </form>
        </td>
    </tr>
    <?php if ($node->hasChildren()): ?>
        <?= $this->partial('admin/partials/menu-rows', [
            'nodes' => $node->children(), 'level' => $level + 1, 'options' => $options, 'blocked' => $blocked, 'panel' => $panel,
        ]) ?>
    <?php endif; ?>
<?php endforeach; ?>
