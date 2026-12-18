<?php /** @var App\Models\Category[] $categories */ ?>
<div class="auth-card auth-card-wide">
    <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 16px;']) ?>
    <?= $this->partial('partials/role-badge', ['role' => 'technician', 'label' => 'Technician Registration']) ?>

    <div class="auth-header">
        <h1 class="auth-title">Join as a Service Partner</h1>
        <p class="auth-subtitle">Expand your business by connecting with homeowners needing your trade. Your
            account will be verified by an admin.</p>
    </div>

    <?= $this->partial('partials/flash') ?>

    <form method="POST" action="<?= e(url('/technician/signup')) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="auth-grid-2">
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name / Business Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control<?= invalid_class('full_name') ?>" placeholder="e.g. Ahmed ElSayed" required autocomplete="name" value="<?= e(old('full_name')) ?>">
                <?= error_for('full_name') ?>
            </div>
            <div class="form-group">
                <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" class="form-control<?= invalid_class('email') ?>" placeholder="ahmed@service.com" required autocomplete="email" value="<?= e(old('email')) ?>">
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
                <label for="category_id" class="form-label">Primary Specialty <span class="required">*</span></label>
                <select id="category_id" name="category_id" class="form-control<?= invalid_class('category_id') ?>" required>
                    <option value="" disabled <?= old('category_id') === '' ? 'selected' : '' ?>>Select your primary trade</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category->id()) ?>" <?= old('category_id') === (string) $category->id() ? 'selected' : '' ?>><?= e($category->name()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= error_for('category_id') ?>
            </div>
        </div>

        <div class="auth-grid-2">
            <div class="form-group">
                <label for="service_area" class="form-label">Service Area / District</label>
                <input type="text" id="service_area" name="service_area" class="form-control<?= invalid_class('service_area') ?>" placeholder="e.g. Nasr City, Cairo" maxlength="150" value="<?= e(old('service_area')) ?>">
                <?= error_for('service_area') ?>
            </div>
            <div class="form-group">
                <label for="experience_years" class="form-label">Years of Experience</label>
                <input type="number" id="experience_years" name="experience_years" class="form-control<?= invalid_class('experience_years') ?>" placeholder="e.g. 5" min="0" max="60" value="<?= e(old('experience_years')) ?>">
                <?= error_for('experience_years') ?>
            </div>
        </div>

        <div class="form-group">
            <?php $idPhotosError = field_error('id_photos'); ?>
            <label for="id_photos" class="form-label">National ID Photo (Front &amp; Back)</label>
            <input type="file" id="id_photos" name="id_photos[]" class="form-control<?= invalid_class('id_photos') ?>"
                   accept="image/jpeg,image/png,image/webp" multiple style="padding:8px;"
                   aria-describedby="id_photos-hint<?= $idPhotosError !== null ? ' id_photos-error' : '' ?>"
                   <?php if ($idPhotosError !== null): ?>aria-invalid="true"<?php endif; ?>>
            <small class="form-hint" id="id_photos-hint">Upload 1 or 2 photos (front &amp; back, JPG/PNG/WebP, max 5 MB each).</small>
            <?php if ($idPhotosError !== null): ?>
                <span class="field-error" id="id_photos-error"><?= e($idPhotosError) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="bio" class="form-label">Short Bio / About Your Services</label>
            <textarea id="bio" name="bio" class="form-control<?= invalid_class('bio') ?>" maxlength="1000"
                placeholder="Briefly describe your experience, certifications, and the services you offer..."
                rows="3"><?= e(old('bio')) ?></textarea>
            <?= error_for('bio') ?>
        </div>

        <div class="auth-grid-2">
            <?= $this->partial('partials/password-field', [
                'name' => 'password', 'label' => 'Password', 'hint' => '(min. 8 chars, A-Z, a-z, 0-9, special)', 'placeholder' => 'Min. 8 characters',
            ]) ?>
            <?= $this->partial('partials/password-field', [
                'name' => 'confirm_password', 'label' => 'Confirm Password', 'placeholder' => 'Repeat password',
            ]) ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Register as Technician</button>
    </form>

    <p class="form-footer-link">Already registered? <a href="<?= e(url('/technician/login')) ?>">Technician Login</a></p>
    <a href="<?= e(url('/select-role')) ?>" class="back-link">&larr; Switch User Type</a>
</div>
