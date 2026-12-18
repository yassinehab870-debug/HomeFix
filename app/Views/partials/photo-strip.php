<?php /** @var App\Models\RequestAttachment[] $photos */ ?>
<?php if ($photos !== []): ?>
    <div class="photo-grid" style="margin-top:12px;">
        <?php foreach ($photos as $photo): ?>
            <?php $src = asset(App\Services\UploadService::publicPath($photo->filePath())); ?>
            <a class="photo-thumb" href="<?= e($src) ?>" target="_blank" rel="noopener">
                <img src="<?= e($src) ?>" alt="<?= e($photo->originalName()) ?>" loading="lazy">
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
