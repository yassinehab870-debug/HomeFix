<?php
/**
 * @var App\Models\User $user
 * @var App\Models\CustomerProfile|null $customer
 * @var App\Models\TechnicianProfile|null $technician
 */
$value = static fn (string $field, ?string $current): string => old($field, (string) $current);
?>
<section class="dashboard-form-card">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('user', 22) ?></span>
                My Profile
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Keep your contact details up to date. Your email address is your login and cannot be changed here.</p>
        </div>
    </div>

    <form method="POST" action="<?= e(url('/profile')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control<?= invalid_class('full_name') ?>" required autocomplete="name" value="<?= e($value('full_name', $user->fullName())) ?>">
                <?= error_for('full_name') ?>
            </div>
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" id="email" class="form-control" value="<?= e($user->email()) ?>" disabled>
            </div>
        </div>

        <?php if (!$user->hasRole('admin')): ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number <span class="required">*</span> <small style="color:var(--text-muted);">01XXXXXXXXX</small></label>
                    <input type="tel" id="phone" name="phone" class="form-control<?= invalid_class('phone') ?>" required pattern="01[0125][0-9]{8}" maxlength="11" autocomplete="tel" value="<?= e($value('phone', $user->phone())) ?>">
                    <?= error_for('phone') ?>
                </div>
                <?php if ($technician !== null): ?>
                    <div class="form-group">
                        <label for="specialty" class="form-label">Primary Specialty</label>
                        <input type="text" id="specialty" class="form-control" value="<?= e($technician->categoryName()) ?>" disabled>
                    </div>
                <?php endif; ?>
                <?php if ($customer !== null || $user->hasRole('customer')): ?>
                    <div class="form-group">
                        <label for="district" class="form-label">District</label>
                        <input type="text" id="district" name="district" class="form-control<?= invalid_class('district') ?>" placeholder="e.g. Maadi, Cairo" maxlength="100" value="<?= e($value('district', $customer?->district())) ?>">
                        <?= error_for('district') ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($user->hasRole('customer')): ?>
            <div class="form-group">
                <label for="address" class="form-label">Address / Neighborhood <span class="required">*</span></label>
                <input type="text" id="address" name="address" class="form-control<?= invalid_class('address') ?>" required maxlength="255" autocomplete="street-address" value="<?= e($value('address', $customer?->address())) ?>">
                <?= error_for('address') ?>
            </div>
        <?php endif; ?>

        <?php if ($technician !== null): ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="service_area" class="form-label">Service Area / District</label>
                    <input type="text" id="service_area" name="service_area" class="form-control<?= invalid_class('service_area') ?>" maxlength="150" value="<?= e($value('service_area', $technician->serviceArea())) ?>">
                    <?= error_for('service_area') ?>
                </div>
                <div class="form-group">
                    <label for="experience_years" class="form-label">Years of Experience</label>
                    <input type="number" id="experience_years" name="experience_years" class="form-control<?= invalid_class('experience_years') ?>" min="0" max="60" value="<?= e($value('experience_years', (string) $technician->experienceYears())) ?>">
                    <?= error_for('experience_years') ?>
                </div>
            </div>
            <div class="form-group">
                <label for="bio" class="form-label">Short Bio / About Your Services</label>
                <textarea id="bio" name="bio" class="form-control<?= invalid_class('bio') ?>" rows="3" maxlength="1000"><?= e($value('bio', $technician->bio())) ?></textarea>
                <?= error_for('bio') ?>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
</section>

<section class="dashboard-form-card">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('lock', 22) ?></span>
                Change Password
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Use at least 8 characters with an uppercase letter, a lowercase letter, a digit and a special character.</p>
        </div>
    </div>

    <form method="POST" action="<?= e(url('/profile/password')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid-3">
            <?= $this->partial('partials/password-field', ['name' => 'current_password', 'label' => 'Current Password', 'autocomplete' => 'current-password']) ?>
            <?= $this->partial('partials/password-field', ['name' => 'password', 'label' => 'New Password', 'placeholder' => 'Min. 8 characters']) ?>
            <?= $this->partial('partials/password-field', ['name' => 'confirm_password', 'label' => 'Confirm New Password', 'placeholder' => 'Repeat new password']) ?>
        </div>
        <button type="submit" class="btn btn-primary">Change Password</button>
    </form>
</section>
