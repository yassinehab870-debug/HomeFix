<?php
/**
 * Success / error messages flashed by the previous request (Post/Redirect/Get).
 * @var string|null $style extra inline style for the alerts
 */
$success = session()->getFlash('success');
$error = session()->getFlash('error');
?>
<?php if (is_string($error) && $error !== ''): ?>
    <div class="alert alert-danger" role="alert" style="<?= e($style ?? '') ?>">
        <?= icon('alert', 18) ?>
        <span><?= e($error) ?></span>
    </div>
<?php endif; ?>
<?php if (is_string($success) && $success !== ''): ?>
    <div class="alert alert-success" role="status" style="<?= e($style ?? '') ?>">
        <?= icon('check', 18) ?>
        <span><?= e($success) ?></span>
    </div>
<?php endif; ?>
