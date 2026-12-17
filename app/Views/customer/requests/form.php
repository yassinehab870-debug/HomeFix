<?php
/**
 * Create or edit (while pending) a service request — Phase 1 form, now persistent.
 *
 * @var App\Models\ServiceRequest|null $request
 * @var App\Models\Category[] $categories
 * @var string[] $urgencies
 * @var int $maxPhotos
 * @var int $preselected category id from ?category= (landing page card), 0 for none
 */
$editing = $request !== null;
$value = static fn (string $field, mixed $current = ''): string => old($field, $current === null ? '' : (string) $current);
$budget = $editing && $request->budget() !== null ? (string) (0 + $request->budget()) : '';
$selectedCategory = $value('category_id', $editing ? $request->categoryId() : (($preselected ?? 0) > 0 ? $preselected : ''));
$selectedUrgency = $value('urgency', $editing ? $request->urgency() : 'Flexible');
$existingPhotos = $editing ? $request->attachments() : [];
$action = $editing ? '/customer/requests/' . $request->id() . '/edit' : '/customer/requests';
?>
<section id="submit-request-section" class="dashboard-form-card">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></span>
                <?= $editing ? 'Edit Request #' . (int) $request->id() : 'Submit a New Service Request' ?>
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                <?= $editing
                    ? 'You can change the details while the request is still open. Technicians who already sent offers will see the update.'
                    : 'Detail your home repair issue, select category, upload photos, and let technicians send you price offers.' ?>
            </p>
        </div>
    </div>

    <form method="POST" action="<?= e(url($action)) ?>" enctype="multipart/form-data" novalidate data-category-form>
        <?= csrf_field() ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="title" class="form-label">Problem Title <span class="required">*</span> <small style="color:var(--text-muted);">(max 150 chars)</small></label>
                <input type="text" id="title" name="title" class="form-control<?= invalid_class('title') ?>" placeholder="e.g. Leaking kitchen sink pipe under cabinet" required maxlength="150" value="<?= e($value('title', $editing ? $request->title() : '')) ?>">
                <?= error_for('title') ?>
            </div>

            <div class="form-group">
                <label for="category" class="form-label">Service Category <span class="required">*</span></label>
                <select id="category" name="category_id" class="form-control<?= invalid_class('category_id') ?>" required data-category-select>
                    <option value="" disabled <?= $selectedCategory === '' ? 'selected' : '' ?>>Select a service category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category->id() ?>" <?= $selectedCategory === (string) $category->id() ? 'selected' : '' ?>><?= e($category->name()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= error_for('category_id') ?>
                <div class="category-quick-pills">
                    <span style="font-size:11px; font-weight:700; color:var(--text-muted); align-self:center;">Quick Select:</span>
                    <?php foreach ($categories as $category): ?>
                        <button type="button" class="category-pill-btn<?= $selectedCategory === (string) $category->id() ? ' active' : '' ?>" data-category-pill="<?= (int) $category->id() ?>"><?= e($category->name()) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Describe Your Problem in Detail <span class="required">*</span> <small style="color:var(--text-muted);">(min 20 chars)</small></label>
            <textarea id="description" name="description" class="form-control<?= invalid_class('description') ?>" placeholder="Please describe the issue in detail — where is it located, how severe is it, and when did it start?..." required minlength="20"><?= e($value('description', $editing ? $request->description() : '')) ?></textarea>
            <?= error_for('description') ?>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="district" class="form-label">Governorate / District <span class="required">*</span></label>
                <input type="text" id="district" name="district" class="form-control<?= invalid_class('district') ?>" placeholder="e.g. Nasr City, Cairo" required maxlength="100" value="<?= e($value('district', $editing ? $request->district() : '')) ?>">
                <?= error_for('district') ?>
            </div>
            <div class="form-group">
                <label for="location_details" class="form-label">Exact Address <span class="required">*</span></label>
                <input type="text" id="location_details" name="location_details" class="form-control<?= invalid_class('location_details') ?>" placeholder="Building, floor, apartment" required maxlength="255" value="<?= e($value('location_details', $editing ? $request->locationDetails() : '')) ?>">
                <?= error_for('location_details') ?>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="urgency" class="form-label">Urgency</label>
                <select id="urgency" name="urgency" class="form-control<?= invalid_class('urgency') ?>">
                    <?php foreach ($urgencies as $urgency): ?>
                        <option value="<?= e($urgency) ?>" <?= $selectedUrgency === $urgency ? 'selected' : '' ?>><?= e($urgency) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= error_for('urgency') ?>
            </div>
            <div class="form-group">
                <label for="preferred_time" class="form-label">Preferred Time <span class="required">*</span></label>
                <input type="text" id="preferred_time" name="preferred_time" class="form-control<?= invalid_class('preferred_time') ?>" placeholder="e.g. Morning, 10am-2pm" required maxlength="100" value="<?= e($value('preferred_time', $editing ? $request->preferredTime() : '')) ?>">
                <?= error_for('preferred_time') ?>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="budget_egp" class="form-label">Budget (EGP) <small style="color:var(--text-muted);">optional</small></label>
                <input type="number" id="budget_egp" name="budget_egp" class="form-control<?= invalid_class('budget_egp') ?>" placeholder="e.g. 500" min="0" max="100000" step="1" value="<?= e($value('budget_egp', $budget)) ?>">
                <?= error_for('budget_egp') ?>
            </div>
            <div class="form-group">
                <label for="photos" class="form-label">Photos <small style="color:var(--text-muted);">optional, up to <?= (int) $maxPhotos ?> (JPG/PNG/WebP, max 5MB each)</small></label>
                <input type="file" id="photos" name="photos[]" class="form-control<?= invalid_class('photos') ?>" accept="image/jpeg,image/png,image/webp" multiple style="padding:8px;">
                <?= error_for('photos') ?>
            </div>
        </div>

        <?php if ($existingPhotos !== []): ?>
            <div class="form-group">
                <span class="form-label">Current Photos <small style="color:var(--text-muted);">tick a photo to remove it</small></span>
                <div class="photo-grid">
                    <?php foreach ($existingPhotos as $photo): ?>
                        <label class="photo-thumb photo-thumb-removable">
                            <img src="<?= e(asset(App\Services\UploadService::publicPath($photo->filePath()))) ?>" alt="<?= e($photo->originalName()) ?>" loading="lazy">
                            <span><input type="checkbox" name="remove_photos[]" value="<?= (int) $photo->id() ?>"> Remove</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: flex-end; align-items: center; gap: 14px; margin-top: 24px; flex-wrap: wrap;">
            <?php if ($editing): ?>
                <a href="<?= e(url('/customer/requests/' . $request->id())) ?>" class="btn btn-outline">Back to Request</a>
            <?php else: ?>
                <button type="reset" class="btn btn-outline">Clear Form</button>
            <?php endif; ?>
            <button type="submit" class="btn-submit">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                <?= $editing ? 'Save Changes' : 'Submit Request Now' ?>
            </button>
        </div>
    </form>
</section>
