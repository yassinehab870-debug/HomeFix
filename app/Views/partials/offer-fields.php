<?php
/**
 * Price / time / materials / note fields of an offer (Phase 1 negotiate panel).
 * Errors and old input are shown only in the panel that was submitted.
 *
 * @var string $prefix unique id prefix
 * @var bool $active this panel was the one submitted
 * @var App\Models\Offer|null $offer current terms when editing
 * @var bool $withPrice false for "accept budget" (price fixed)
 */
$withPrice = $withPrice ?? true;
$val = static function (string $field, mixed $current) use ($active): string {
    return $active ? old($field, $current === null ? '' : (string) $current) : ($current === null ? '' : (string) $current);
};
$err = static fn (string $field): string => $active ? error_for($field) : '';
$inv = static fn (string $field): string => $active ? invalid_class($field) : '';
$materials = $active ? old('includes_materials', ($offer?->includesMaterials() ?? false) ? '1' : '') === '1' : ($offer?->includesMaterials() ?? false);
$price = $offer !== null ? (string) (0 + $offer->price()) : null;
?>
<div class="form-grid-2">
    <?php if ($withPrice): ?>
        <div class="form-group">
            <label class="form-label" for="<?= e($prefix) ?>-price">Your Proposed Price (EGP) <span class="required">*</span></label>
            <input type="number" id="<?= e($prefix) ?>-price" name="price_egp" class="form-control<?= $inv('price_egp') ?>" placeholder="e.g. 350" min="1" max="100000" step="1" required value="<?= e($val('price_egp', $price)) ?>">
            <?= $err('price_egp') ?>
        </div>
    <?php endif; ?>
    <div class="form-group">
        <label class="form-label" for="<?= e($prefix) ?>-eta"><?= $withPrice ? 'Your Proposed Time / Arrival' : 'Confirm Your Arrival / Start Time' ?> <span class="required">*</span></label>
        <input type="text" id="<?= e($prefix) ?>-eta" name="eta_or_duration" class="form-control<?= $inv('eta_or_duration') ?>" placeholder="<?= $withPrice ? 'e.g. Tomorrow morning, ~2 hrs' : 'e.g. Today at 4 PM, within 1 hour' ?>" maxlength="100" required value="<?= e($val('eta_or_duration', $offer?->eta())) ?>">
        <?= $err('eta_or_duration') ?>
    </div>
</div>
<div class="form-group" style="margin-top: 8px;">
    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;color:var(--text-primary);">
        <input type="checkbox" name="includes_materials" value="1" <?= $materials ? 'checked' : '' ?>>
        Price includes spare parts &amp; materials
    </label>
</div>
<?php if ($withPrice): ?>
    <div class="form-group">
        <label class="form-label" for="<?= e($prefix) ?>-note">Message to Customer <small style="color:var(--text-muted);">(optional, max 300 chars)</small></label>
        <textarea id="<?= e($prefix) ?>-note" name="note" class="form-control<?= $inv('note') ?>" placeholder="Explain your pricing, approach, or warranty..." maxlength="300" style="min-height:70px;"><?= e($val('note', $offer?->note())) ?></textarea>
        <?= $err('note') ?>
    </div>
<?php endif; ?>
