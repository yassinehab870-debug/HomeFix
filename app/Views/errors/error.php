<?php /** @var int $status  @var string $message */ ?>
        <div class="auth-card">
            <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 16px;']) ?>

            <div class="auth-header">
                <h1 class="auth-title" style="font-size: 44px; color: var(--primary);"><?= (int) $status ?></h1>
                <p class="auth-subtitle"><?= e($message) ?></p>
            </div>

            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="<?= e(url('/select-role')) ?>" class="btn btn-outline btn-sm" data-history-back>&larr; Go Back</a>
                <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-sm">Return to Homepage</a>
            </div>
        </div>
