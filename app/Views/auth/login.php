<?php
/** @var string $role  @var array{badge: string, title: string, subtitle: string, footer: ?string, signup: ?string, back: array{0: string, 1: string}} $portal */
?>
<div class="auth-card">
    <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 16px;']) ?>
    <?= $this->partial('partials/role-badge', ['role' => $role, 'label' => $portal['badge']]) ?>

    <div class="auth-header">
        <h1 class="auth-title"><?= e($portal['title']) ?></h1>
        <p class="auth-subtitle"><?= e($portal['subtitle']) ?></p>
    </div>

    <?= $this->partial('partials/flash') ?>

    <form method="POST" action="<?= e(url('/' . $role . '/login')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email" class="form-label">Email Address <span class="required">*</span></label>
            <div class="input-wrapper">
                <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com" required autocomplete="email" value="<?= e(old('email')) ?>">
            </div>
        </div>

        <?= $this->partial('partials/password-field', [
            'name' => 'password', 'label' => 'Password', 'placeholder' => 'Enter your password', 'autocomplete' => 'current-password',
        ]) ?>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Sign In</button>
    </form>

    <?php if ($portal['signup'] !== null): ?>
        <p class="form-footer-link"><?= e($portal['footer']) ?> <a href="<?= e(url('/' . $role . '/signup')) ?>"><?= e($portal['signup']) ?></a></p>
    <?php endif; ?>
    <a href="<?= e(url($portal['back'][0])) ?>" class="back-link">&larr; <?= e($portal['back'][1]) ?></a>
</div>
