<?php
/**
 * Fields shared by the "add" and "edit" Menu Manager forms.
 *
 * @var string $prefix  unique id prefix
 * @var App\Models\MenuItem|null $item  item being edited (null = new)
 * @var bool $useOld   re-display the submitted values after a validation error
 * @var array<int, array{item: App\Models\MenuItem, level: int}> $options  parents, in tree order
 * @var int[] $blocked  parent ids that would create a loop
 */
$roles = ['' => 'All roles (shared)', '1' => 'Customer', '2' => 'Technician', '3' => 'Admin'];
$roleNames = ['' => 'All roles', 1 => 'Customer', 2 => 'Technician', 3 => 'Admin'];
$value = static function (string $field, mixed $current) use ($useOld): string {
    return $useOld ? old($field) : (string) ($current ?? '');
};
$label = $value('label', $item?->label());
$route = $value('route', $item?->route());
$iconValue = $value('icon', $item?->icon());
$role = $value('role_id', $item?->roleId());
$parent = $value('parent_id', $item?->parentId());
$order = $value('sort_order', $item?->sortOrder());
$enabled = $useOld ? old('is_active') === '1' : ($item?->isEnabled() ?? true);
$err = static fn (string $f): string => $useOld ? error_for($f) : '';
$bad = static fn (string $f): string => $useOld ? invalid_class($f) : '';
?>
<div class="form-row-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-label" style="font-size:13px;">Label <span class="required">*</span></label>
        <input type="text" id="<?= e($prefix) ?>-label" name="label" class="form-control<?= $bad('label') ?>" required maxlength="60" placeholder="e.g. Reports" value="<?= e($label) ?>">
        <?= $err('label') ?>
    </div>
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-route" style="font-size:13px;">Route</label>
        <input type="text" id="<?= e($prefix) ?>-route" name="route" class="form-control<?= $bad('route') ?>" maxlength="150" placeholder="/admin/requests (empty = dropdown heading)" value="<?= e($route) ?>">
        <?= $err('route') ?>
    </div>
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-role" style="font-size:13px;">Menu</label>
        <select id="<?= e($prefix) ?>-role" name="role_id" class="form-control<?= $bad('role_id') ?>">
            <?php foreach ($roles as $key => $name): ?>
                <option value="<?= e($key) ?>"<?= $role === (string) $key ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('role_id') ?>
    </div>
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-parent" style="font-size:13px;">Parent</label>
        <select id="<?= e($prefix) ?>-parent" name="parent_id" class="form-control<?= $bad('parent_id') ?>">
            <option value="">— Top level —</option>
            <?php foreach ($options as $option): ?>
                <?php $o = $option['item']; $oid = (int) $o->id(); ?>
                <?php if (in_array($oid, $blocked, true)) { continue; } ?>
                <option value="<?= $oid ?>"<?= $parent === (string) $oid ? ' selected' : '' ?>>
                    <?= str_repeat('&nbsp;&nbsp;&nbsp;', $option['level'] - 1) ?><?= e($o->label()) ?> (<?= e($roleNames[$o->roleId() ?? ''] ?? '?') ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('parent_id') ?>
    </div>
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-icon" style="font-size:13px;">Icon</label>
        <select id="<?= e($prefix) ?>-icon" name="icon" class="form-control<?= $bad('icon') ?>">
            <option value="">None</option>
            <?php foreach (App\Models\MenuItem::ICONS as $name): ?>
                <option value="<?= e($name) ?>"<?= $iconValue === $name ? ' selected' : '' ?>><?= e(ucfirst($name)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('icon') ?>
    </div>
    <div>
        <label class="form-label" for="<?= e($prefix) ?>-order" style="font-size:13px;">Order</label>
        <input type="number" id="<?= e($prefix) ?>-order" name="sort_order" class="form-control<?= $bad('sort_order') ?>" min="-999" max="999" step="1" placeholder="<?= $item === null ? 'Auto (last)' : '' ?>" value="<?= e($order) ?>">
        <?= $err('sort_order') ?>
    </div>
</div>
<label style="display:inline-flex;align-items:center;gap:8px;margin-top:12px;font-size:13px;font-weight:600;color:var(--text-secondary);cursor:pointer;">
    <input type="checkbox" name="is_active" value="1"<?= $enabled ? ' checked' : '' ?>> Show in the menu
</label>
