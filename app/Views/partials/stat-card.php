<?php
/** @var string $color  @var string $label  @var string $icon  @var int|string $value  @var string $note trusted HTML: callers escape any data inside it */
?>
<div class="stat-card <?= e($color) ?>">
    <div class="stat-header">
        <span class="stat-label"><?= e($label) ?></span>
        <div class="stat-icon"><?= icon($icon, 22) ?></div>
    </div>
    <div class="stat-number"><?= e($value) ?></div>
    <span style="font-size: 12px; color: var(--text-secondary);"><?= $note ?></span>
</div>
