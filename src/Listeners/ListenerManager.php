<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\Events\Listeners;

use Medas\Core\{Attributes\Service, Interfaces\EventListener};
use Medas\Events\EventListener as MethodListener;
use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Finds the listeners for an event: those for its own class, its parent classes and its interfaces, as PSR-14
 * requires. A listener typed with a parent class or an interface is type-compatible with the event, so it applies too.
 *
 * Listeners run in order of priority, highest first. Among listeners with equal priority, those for the event's own
 * class come first, then those for its parent classes, nearest first, and then those for its interfaces. A listener
 * that applies through more than one of these types, like `Base|Child $event` for a `Child` event, runs once.
 *
 * @state Keeps the listener table, and the merged listeners for each event class it has been asked about, for the
 *        lifetime of the process. Both are derived from the code, so they can't change while it runs.
 * @cache The listener table, keyed by the type each listener declares, is cached under this class's name in the
 *        `'default'` cache. A new or changed listener only takes effect after the caches are cleared.
 */
#[Service]
class ListenerManager implements ListenerProviderInterface
{
    /** @var array<string, EventListener[]>|null */
    private array|null $listeners = null;

    /** @var array<string, EventListener[]> Keyed by event class */
    private array $listenersByEventClass = [];

    public function __construct(
        /** Finds the listeners when they aren't cached. */
        private readonly ListenerFinder $listenerFinder,
    )
    {
    }

    /**
     * Returns what to call for an event, in order. Each service is only created once its turn comes.
     *
     * @return callable[]
     */
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->listenersFor($event::class, $event) as $listener) {
            yield $listener->callable();
        }
    }

    /**
     * Does the same for the name of an event class, so there doesn't have to be an event yet.
     *
     * @return callable[]
     */
    public function getListenersForEventType(string $eventType): iterable
    {
        foreach ($this->listenersFor($eventType, $eventType) as $listener) {
            yield $listener->callable();
        }
    }

    /**
     * @param object|string $subject The event, or its class name. An object is passed on to `class_parents()` and
     *                               `class_implements()` where possible, because the name of an anonymous class can't
     *                               be looked up.
     *
     * @return EventListener[]
     */
    private function listenersFor(string $eventClass, object|string $subject): array
    {
        // Merging is done once per event class, so every later dispatch of that class
        // is a single lookup.
        return $this->listenersByEventClass[$eventClass] ??= $this->mergeListeners(
            $eventClass,
            $subject
        );
    }

    /** @return EventListener[] */
    private function mergeListeners(string $eventClass, object|string $subject): array
    {
        $table = $this->getListeners();
        $types = [$eventClass];

        // An unknown class name, as lazyDispatch() may be given, only has its own listeners
        if (is_object($subject) || class_exists($subject) || interface_exists($subject)) {
            $types = [
                $eventClass,
                ...array_values(class_parents($subject)),
                ...array_values(class_implements($subject)),
            ];
        }

        $merged = [];
        $seen = [];

        foreach ($types as $type) {
            foreach ($table[$type] ?? [] as $listener) {
                $key = $listener instanceof MethodListener
                    ? $listener->classAndMethod()
                    : spl_object_id($listener);

                // A union-typed listener is registered once per type, but must run only once per event
                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $merged[] = $listener;
            }
        }

        // usort is stable, so listeners with equal priority keep the order built above:
        // own class, then parents, then interfaces, each in discovery order.
        usort(
            $merged,
            static fn(EventListener $a, EventListener $b) => $b->priority() <=> $a->priority()
        );

        return $merged;
    }

    /**
     * Returns the listener table, keyed by the type each listener declares. A listener for a parent class or an
     * interface is only listed under that type, not under the events it also applies to.
     *
     * @return array<string, EventListener[]>
     */
    public function getListeners(): array
    {
        // The table is derived from the code, so it cannot change while the process
        // runs. The cache stays the source, so a persistent cache still spares a fresh
        // process the scan; holding the result here only avoids asking the cache on
        // every dispatch, which happens tens of thousands of times per request.
        return $this->listeners ??= cache(__CLASS__, fn() => $this->listenerFinder->findAll());
    }
}
