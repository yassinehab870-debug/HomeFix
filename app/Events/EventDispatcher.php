<?php

declare(strict_types=1);

namespace App\Events;

use App\Listeners\ListenerInterface;
use Closure;
use Throwable;

/**
 * Observer pattern: listeners subscribe to an event class (or an interface / parent class
 * the event has) and are called in the order they subscribed.
 *
 * By default a failing listener stops the dispatch (good for tests). In production an
 * error handler is passed so a failed notification is logged and never undoes the action
 * that already happened.
 */
final class EventDispatcher
{
    /** @var array<int, array{event: string, listener: ListenerInterface}> */
    private array $listeners = [];

    /** @param (Closure(Throwable, DomainEvent): void)|null $onListenerError */
    public function __construct(private ?Closure $onListenerError = null)
    {
    }

    public function listen(string $eventClass, ListenerInterface $listener): void
    {
        $this->listeners[] = ['event' => $eventClass, 'listener' => $listener];
    }

    public function dispatch(DomainEvent $event): void
    {
        foreach ($this->listenersFor($event) as $listener) {
            try {
                $listener->handle($event);
            } catch (Throwable $e) {
                if ($this->onListenerError === null) {
                    throw $e;
                }
                ($this->onListenerError)($e, $event);
            }
        }
    }

    /** @return ListenerInterface[] */
    public function listenersFor(DomainEvent $event): array
    {
        $found = [];
        foreach ($this->listeners as $entry) {
            if ($event instanceof $entry['event'] && !in_array($entry['listener'], $found, true)) {
                $found[] = $entry['listener'];
            }
        }
        return $found;
    }
}
