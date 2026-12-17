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

#[Service]
readonly class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private Listeners\ListenerManager $listenerManager,

        // Debug information is only ever read in development. Elsewhere, it is dropped
        // here, so its listener (and the gatherer behind it) is never created.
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
