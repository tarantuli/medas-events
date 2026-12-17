<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\Events;

use Medas\Core\{
    Attributes\Service,
    Events\DebugInformation,
    Interfaces\EventDispatcher as EventDispatcherInterface
};
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * The default `EventDispatcher`. Listeners run immediately, one after another, and an exception in one of them stops
 * the rest and reaches the code that dispatched the event.
 *
 * Outside development mode, `DebugInformation` events are dropped, since nobody reads those.
 *
 * @notFor Work that can wait or may be retried. Put that in a task queue.
 * @see Listeners\ListenerManager For which listeners an event reaches, and in what order.
 */
#[Service]
readonly class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        /** Finds the listeners for an event. */
        private Listeners\ListenerManager $listenerManager,

        /**
         * Whether `DebugInformation` events are passed on. Dropping them here means that their listener, and what it
         * needs, is never created. `EventsPackage` sets this.
         */
        private bool                      $isDev = false,
    )
    {
    }

    public function dispatch(object $event): object
    {
        if (!$this->isDev && $event instanceof DebugInformation) {
            return $event;
        }

        foreach ($this->listenerManager->getListenersForEvent($event) as $listener) {
            $listener($event);

            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                return $event;
            }
        }

        return $event;
    }

    public function lazyDispatch(string $eventType, callable $callable): object|null
    {
        if (!$this->isDev && is_a($eventType, DebugInformation::class, true)) {
            return null;
        }

        $event = null;

        foreach ($this->listenerManager->getListenersForEventType($eventType) as $listener) {
            if ($event === null) {
                $event = $callable();
            }

            $listener($event);

            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                return $event;
            }
        }

        return $event;
    }
}
