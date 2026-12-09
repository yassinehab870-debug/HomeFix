<?php
/** @var string $title  @var string $content */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'HomeFix') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>
<body>

    <div class="auth-page-wrapper">
<?= $content ?>
    </div>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
