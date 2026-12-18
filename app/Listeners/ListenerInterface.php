<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\DomainEvent;

/** Observer side of the event system: reacts to events it subscribed to. */
interface ListenerInterface
{
    public function handle(DomainEvent $event): void;
}
