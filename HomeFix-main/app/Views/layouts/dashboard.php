<?php
/**
 * Dashboard shell shared by all roles: topbar, dynamic menu (from menu_items), flash
 * messages and the page. $authUser, $menu, $notifications and $unreadCount come from
 * DashboardComposer.
 *
 * @var string $title  @var string $content
 * @var App\Models\User|null $authUser  @var App\Models\MenuItem[] $menu
 * @var App\Models\Notification[] $notifications  @var int $unreadCount
 */
$portalLabels = ['customer' => 'Customer Portal', 'technician' => 'Technician Portal', 'admin' => 'Super Administration'];
$role = $authUser?->role() ?? 'customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'HomeFix') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>
<body class="dashboard-body">

    <header class="topbar">
        <div class="topbar-left">
            <?= $this->partial('partials/logo') ?>
            <span class="portal-badge <?= e($role) ?>"><?= e($portalLabels[$role]) ?></span>
        </div>
        <div class="topbar-right">
            <div class="notif-wrapper" data-dropdown data-notif-poll="<?= e(url('/notifications/unread-count')) ?>">
                <button type="button" class="notif-btn" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Notifications<?= $unreadCount > 0 ? ' (' . (int) $unreadCount . ' unread)' : '' ?>">
                    <?= icon('bell') ?>
                    <?php if ($unreadCount > 0): ?><span class="notif-count"><?= (int) $unreadCount ?></span><?php endif; ?>
                </button>
                <div class="notif-dropdown" data-dropdown-menu>
                    <div class="notif-header">
                        <span>Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                            <form method="POST" action="<?= e(url('/notifications/read-all')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="notif-mark">Mark all read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if ($notifications === []): ?>
                        <div class="notif-empty">You have no notifications yet.</div>
                    <?php endif; ?>
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notif-item<?= $notification->isRead() ? '' : ' unread' ?>">
                            <div class="notif-message">
                                <?php if ($notification->link() !== null): ?>
                                    <form method="POST" action="<?= e(url('/notifications/' . $notification->id() . '/open')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="notif-open"><?= e($notification->message()) ?></button>
                                    </form>
                                <?php else: ?>
                                    <?= e($notification->message()) ?>
                                <?php endif; ?>
                            </div>
                            <div class="notif-meta">
                                <span class="notif-time"><?= e(date('M d, g:ia', strtotime((string) $notification->createdAt()))) ?></span>
                                <?php if (!$notification->isRead()): ?>
                                    <form method="POST" action="<?= e(url('/notifications/' . $notification->id() . '/read')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="notif-mark">Mark read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <a class="notif-footer" href="<?= e(url('/notifications')) ?>">View all notifications</a>
                </div>
            </div>
            <?php if ($authUser !== null): ?>
                <a href="<?= e(url('/profile')) ?>" class="topbar-user" title="My profile">
                    <span class="user-avatar"><?= e($authUser->initial()) ?></span>
                    <span>Welcome, <strong><?= e($authUser->fullName()) ?></strong></span>
                </a>
            <?php endif; ?>
            <form method="POST" action="<?= e(url('/logout')) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn-logout" title="Sign out of your account">
                    <?= icon('logout') ?>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <?php if ($menu !== []): ?>
        <nav class="dash-nav" aria-label="Main menu">
            <?= $this->partial('partials/menu', ['items' => $menu, 'level' => 0]) ?>
        </nav>
    <?php endif; ?>

    <main class="dashboard-content">
        <?= $this->partial('partials/flash', ['style' => 'margin-bottom: 20px;']) ?>
<?= $content ?>
    </main>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
