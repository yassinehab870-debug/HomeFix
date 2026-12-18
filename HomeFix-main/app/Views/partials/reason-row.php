<?php
/**
 * A hidden table row holding a small POST form with a reason field. A button with
 * data-panel-toggle="<id>" in the item's row opens it (no prompt(), D14). After a failed
 * validation the row reopens because the form posts back its own panel id.
 *
 * @var string $id  @var int $colspan  @var string $action  @var string $label
 * @var string $button  @var string|null $buttonClass  @var string|null $buttonStyle  @var bool|null $required
 * @var string|null $field  @var string|null $placeholder  @var string|null $hint  @var string|null $value
 */
$field ??= 'reason';
$required ??= false;
$open = old('panel') === $id;
?>
<tr class="panel-row" id="<?= e($id) ?>" data-panel <?= $open ? '' : 'hidden' ?>>
    <td colspan="<?= (int) $colspan ?>" style="background: var(--bg-surface-alt);">
        <form method="POST" action="<?= e($action) ?>" novalidate style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="panel" value="<?= e($id) ?>">
            <div style="flex:1;min-width:260px;">
                <label class="form-label" for="<?= e($id) ?>-input" style="font-size:13px;"><?= e($label) ?><?php if ($required): ?> <span class="required">*</span><?php endif; ?></label>
                <input type="text" id="<?= e($id) ?>-input" name="<?= e($field) ?>" class="form-control<?= $open ? invalid_class($field) : '' ?>"
                       maxlength="500" <?= $required ? 'required minlength="5"' : '' ?>
                       placeholder="<?= e($placeholder ?? '') ?>" value="<?= e($open ? old($field) : ($value ?? '')) ?>">
                <?= $open ? error_for($field) : '' ?>
                <?php if (!empty($hint)): ?><div style="font-size:12px;color:var(--text-muted);margin-top:4px;"><?= e($hint) ?></div><?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" data-panel-close>Cancel</button>
                <button type="submit" class="btn btn-sm <?= e($buttonClass ?? 'btn-secondary') ?>" style="<?= e($buttonStyle ?? '') ?>"><?= e($button) ?></button>
            </div>
        </form>
    </td>
</tr>
