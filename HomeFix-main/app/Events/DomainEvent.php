<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Something that happened in the domain (Observer pattern). Services dispatch events;
 * listeners react (notifications, audit log) without the services knowing about them.
 */
abstract class DomainEvent
{
    /** Short class name, e.g. "OfferAccepted". */
    public function name(): string
    {
        $class = static::class;
        return substr($class, (int) strrpos($class, '\\') + 1);
    }
}
