<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\DomainEvent;
use App\Events\NotifiesUsers;
use App\Repositories\NotificationRepositoryInterface;

/** FR-5.1: turns an event's notices into rows in the notifications table. */
final class NotifyPartiesListener implements ListenerInterface
{
    public function __construct(private NotificationRepositoryInterface $notifications)
    {
    }

    public function handle(DomainEvent $event): void
    {
        if (!$event instanceof NotifiesUsers) {
            return;
        }
        foreach ($event->notices() as $notice) {
            $this->notifications->create($notice->userId, $notice->message, $notice->link);
        }
    }
}
