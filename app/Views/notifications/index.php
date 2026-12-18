<?php
/**
 * FR-5.1: full notification history. Opening one marks it read and follows its link.
 *
 * @var App\Models\Notification[] $items  @var int $total  @var int $unread  @var int $page  @var int $pages
 */
?>
<section style="margin-bottom: 40px;">
    <div class="dashboard-section-header">
        <div>
            <h2 class="section-title">
                <span class="title-icon"><?= icon('bell', 22) ?></span>
                Notifications (<?= (int) $total ?>)
            </h2>
            <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                Updates about your requests, offers, jobs and account. <?= (int) $unread ?> unread.
            </p>
        </div>
        <?php if ($unread > 0): ?>
            <form method="POST" action="<?= e(url('/notifications/read-all')) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm">Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($items === []): ?>
        <div class="dashboard-form-card" style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 14px;">
            You have no notifications yet. You will be told here when something happens on your requests, offers or account.
        </div>
    <?php else: ?>
        <div class="notif-list">
            <?php foreach ($items as $notification): ?>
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
                        <span class="notif-time"><?= e(date('M d, Y g:ia', strtotime((string) $notification->createdAt()))) ?></span>
                        <?php if (!$notification->isRead()): ?>
                            <form method="POST" action="<?= e(url('/notifications/' . $notification->id() . '/read')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="notif-mark">Mark read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="notif-pager" aria-label="Notification pages">
                <?php if ($page > 1): ?>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/notifications', ['page' => $page - 1])) ?>">&larr; Newer</a>
                <?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/notifications', ['page' => $page + 1])) ?>">Older &rarr;</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
