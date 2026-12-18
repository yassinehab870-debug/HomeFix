<?php
/**
 * Recursive menu renderer for the self-referencing menu tree: each item renders its
 * children by including this same partial one level deeper.
 *
 * @var App\Models\MenuItem[] $items  @var int $level
 */
?>
<ul class="<?= $level === 0 ? 'dash-nav-list' : 'dash-nav-dropdown' ?>"<?= $level === 0 ? '' : ' data-dropdown-menu' ?>>
    <?php foreach ($items as $item): ?>
        <?php $classes = 'dash-nav-item' . ($item->hasChildren() ? ' has-children' : '') . ($item->isActive() ? ' active' : ''); ?>
        <li class="<?= e($classes) ?>"<?= $item->hasChildren() ? ' data-dropdown' : '' ?>>
            <?php if ($item->route() !== null): ?>
                <a href="<?= e(url($item->route())) ?>" class="dash-nav-link"<?= $item->isActive() && !$item->hasChildren() ? ' aria-current="page"' : '' ?>>
                    <?= icon($item->icon()) ?>
                    <span><?= e($item->label()) ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="dash-nav-link" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                    <?= icon($item->icon()) ?>
                    <span><?= e($item->label()) ?></span>
                    <span class="dash-nav-caret"><?= icon('chevron', 14) ?></span>
                </button>
            <?php endif; ?>
            <?php if ($item->hasChildren()): ?>
                <?= $this->partial('partials/menu', ['items' => $item->children(), 'level' => $level + 1]) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
