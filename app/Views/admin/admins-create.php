<?php /** @var App\Models\User $authUser */ ?>
<div class="auth-card">
    <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 16px;']) ?>
    <?= $this->partial('partials/role-badge', ['role' => 'admin', 'label' => 'Admin Registration']) ?>

    <div class="auth-header">
        <h1 class="auth-title">Create Admin Account</h1>
        <p class="auth-subtitle">Logged in as <strong><?= e($authUser->fullName()) ?></strong> — add a trusted administrator</p>
    </div>

    <?= $this->partial('partials/flash') ?>

    <form method="POST" action="<?= e(url('/admin/admins/new')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control<?= invalid_class('full_name') ?>" placeholder="Administrator Name" required value="<?= e(old('full_name')) ?>">
            <?= error_for('full_name') ?>
        </div>
        <div class="form-group">
            <label for="email" class="form-label">Admin Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" class="form-control<?= invalid_class('email') ?>" placeholder="admin@homefix.com" required value="<?= e(old('email')) ?>">
            <?= error_for('email') ?>
        </div>
        <?= $this->partial('partials/password-field', [
            'name' => 'password', 'label' => 'Password', 'hint' => '(min. 8 chars, A-Z, a-z, 0-9, special)', 'placeholder' => 'Create password',
        ]) ?>
        <?= $this->partial('partials/password-field', [
            'name' => 'confirm_password', 'label' => 'Confirm Password', 'placeholder' => 'Repeat password',
        ]) ?>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Create Admin Account</button>
    </form>

    <p class="form-footer-link"><a href="<?= e(url('/admin/admins')) ?>">&larr; Back to Administrators</a></p>
</div>
