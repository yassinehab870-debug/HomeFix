<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Events\DomainEvent;
use App\Events\EventDispatcher;
use App\Listeners\NotifyPartiesListener;
use App\Listeners\WriteAuditLogListener;
use App\Services\AuditService;

/** Builds the production listener wiring on top of in-memory repositories. */
final class TestEvents
{
    public static function dispatcher(
        ?InMemoryNotificationRepository $notifications = null,
        ?InMemoryAuditLogRepository $audit = null
    ): EventDispatcher {
        $events = new EventDispatcher();
        $events->listen(DomainEvent::class, new WriteAuditLogListener(new AuditService($audit ?? new InMemoryAuditLogRepository())));
        $events->listen(DomainEvent::class, new NotifyPartiesListener($notifications ?? new InMemoryNotificationRepository()));
        return $events;
    }
}
