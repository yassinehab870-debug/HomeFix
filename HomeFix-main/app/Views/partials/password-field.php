<?php
/**
 * Password input with the show/hide toggle from Phase 1.
 * @var string $name  @var string $label  @var string|null $hint  @var string|null $placeholder
 * @var string|null $autocomplete  @var bool|null $required
 */
$autocomplete ??= 'new-password';
?>
<div class="form-group">
    <label for="<?= e($name) ?>" class="form-label"><?= e($label) ?> <span class="required">*</span><?php if (!empty($hint)): ?> <small style="color:var(--text-muted);"><?= e($hint) ?></small><?php endif; ?></label>
    <div class="input-wrapper">
        <input type="password" id="<?= e($name) ?>" name="<?= e($name) ?>" class="form-control<?= invalid_class($name) ?>"
               placeholder="<?= e($placeholder ?? '') ?>" required autocomplete="<?= e($autocomplete) ?>"
               <?php if (field_error($name) !== null): ?>aria-invalid="true" aria-describedby="<?= e($name) ?>-error"<?php endif; ?>>
        <button type="button" class="input-toggle-btn" data-toggle-password="<?= e($name) ?>" title="Show/Hide password" aria-label="Toggle password visibility">
            <?= icon('eye', 18) ?>
        </button>
    </div>
    <?= error_for($name) ?>
</div>
