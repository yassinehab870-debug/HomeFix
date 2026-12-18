<?php
/**
 * Header block of a request card (Phase 1 markup): id, status, category, urgency, title,
 * description and meta line.
 *
 * @var App\Models\ServiceRequest $request
 * @var bool $truncate shorten the description (lists)
 */
$description = $request->description();
if (($truncate ?? false) && mb_strlen($description) > 220) {
    $description = mb_substr($description, 0, 220) . '…';
}
?>
<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
    <span class="td-id" style="font-size:13px;">#<?= (int) $request->id() ?></span>
    <span class="badge badge-<?= e(status_badge_class($request->status())) ?>"><?= e(status_label($request->status())) ?></span>
    <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--secondary);"></span> <?= e($request->categoryName()) ?></span>
    <?php if ($request->urgency() === 'Emergency'): ?><span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span><?php elseif ($request->urgency() !== 'Flexible'): ?><span style="color:var(--warning);font-size:12px;font-weight:700;">⏰ <?= e($request->urgency()) ?></span><?php endif; ?>
</div>
<h3 style="font-size:16px;font-weight:700;margin-top:6px;color:var(--text-primary);"><?= e($request->title()) ?></h3>
<p style="font-size:13px;color:var(--text-secondary);margin-top:4px;max-width:600px;"><?= nl2br(e($description)) ?></p>
<div style="font-size:12px;color:var(--text-muted);margin-top:6px;">
    <?php if ($request->district()): ?>📍 <?= e($request->district()) ?> · <?php endif; ?>
    Submitted <?= e(date('M d, Y', strtotime((string) $request->createdAt()))) ?>
    <?php if ($request->preferredTime()): ?> · 🕒 <?= e($request->preferredTime()) ?><?php endif; ?>
    <?php if ($request->budget() !== null): ?> · Budget: <?= e(egp($request->budget())) ?><?php endif; ?>
    <?php if ($request->finalPrice() !== null): ?> · <strong>Final: <?= e(egp($request->finalPrice())) ?></strong><?php endif; ?>
    <?php if ($request->attachmentCount() > 0): ?> · 📷 <?= $request->attachmentCount() ?> photo<?= $request->attachmentCount() === 1 ? '' : 's' ?><?php endif; ?>
</div>
