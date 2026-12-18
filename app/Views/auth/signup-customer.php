<div class="auth-card auth-card-wide">
    <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 16px;']) ?>
    <?= $this->partial('partials/role-badge', ['role' => 'customer', 'label' => 'Customer Registration']) ?>

    <div class="auth-header">
        <h1 class="auth-title">Create Customer Account</h1>
        <p class="auth-subtitle">Join thousands of homeowners booking reliable repairs</p>
    </div>

    <?= $this->partial('partials/flash') ?>

    <form method="POST" action="<?= e(url('/customer/signup')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="auth-grid-2">
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control<?= invalid_class('full_name') ?>" placeholder="e.g. Ahmed Mohamed" required autocomplete="name" value="<?= e(old('full_name')) ?>">
                <?= error_for('full_name') ?>
            </div>
            <div class="form-group">
                <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" class="form-control<?= invalid_class('email') ?>" placeholder="ahmed@example.com" required autocomplete="email" value="<?= e(old('email')) ?>">
                <?= error_for('email') ?>
            </div>
        </div>

        <div class="auth-grid-2">
            <div class="form-group">
                <label for="phone" class="form-label">Phone Number <span class="required">*</span> <small style="color:var(--text-muted);">01XXXXXXXXX</small></label>
                <input type="tel" id="phone" name="phone" class="form-control<?= invalid_class('phone') ?>" placeholder="e.g. 01012345678" required pattern="01[0125][0-9]{8}" maxlength="11" autocomplete="tel" value="<?= e(old('phone')) ?>">
                <?= error_for('phone') ?>
            </div>
            <div class="form-group">
                <label for="address" class="form-label">Address / Neighborhood <span class="required">*</span></label>
                <input type="text" id="address" name="address" class="form-control<?= invalid_class('address') ?>" placeholder="District, City" required maxlength="255" autocomplete="street-address" value="<?= e(old('address')) ?>">
                <?= error_for('address') ?>
            </div>
        </div>

        <div class="auth-grid-2">
            <?= $this->partial('partials/password-field', [
                'name' => 'password', 'label' => 'Password', 'hint' => '(min. 8 chars, A-Z, a-z, 0-9, special)', 'placeholder' => 'Min. 8 characters',
            ]) ?>
            <?= $this->partial('partials/password-field', [
                'name' => 'confirm_password', 'label' => 'Confirm Password', 'placeholder' => 'Repeat password',
            ]) ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Create Account</button>
    </form>

    <p class="form-footer-link">Already have an account? <a href="<?= e(url('/customer/login')) ?>">Sign In</a></p>
    <a href="<?= e(url('/select-role')) ?>" class="back-link">&larr; Switch User Type</a>
</div>
