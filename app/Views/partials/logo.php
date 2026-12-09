<?php /** Brand logo linking to the landing page. @var string $style */ ?>
<a href="<?= e(url('/')) ?>" class="logo" style="<?= e($style ?? '') ?>">
    <span class="logo-badge-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
        </svg>
    </span>
    Home<span>Fix</span>
</a>
