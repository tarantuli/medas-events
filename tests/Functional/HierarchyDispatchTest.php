<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\EventsTest\Functional;

use Medas\Events\EventDispatcher;
use Medas\EventsTest\MockUps\{HierarchyChildEvent, HierarchyParentEvent};
use PHPUnit\Framework\TestCase;

/**
 * Listeners for a parent class or an interface of an event apply to it too, as PSR-14 requires.
 */
class HierarchyDispatchTest extends TestCase
{
    public function testParentEventOnlyReachesListenersForItsOwnClass(): void
    {
        $event = service(EventDispatcher::class)->dispatch(new HierarchyParentEvent());

        self::assertSame(['parent at 10', 'parent', 'union'], $event->calls);
    }

    public function testChildEventReachesListenersForParentsAndInterfaces(): void
    {
        $event = service(EventDispatcher::class)->dispatch(new HierarchyChildEvent());

        // Priority first; among equal priorities the own class, then parents, then interfaces.
        // The union listener matches both the child and the parent, but runs once.
        self::assertSame(['parent at 10', 'child', 'union', 'parent', 'marker'], $event->calls);
    }

    public function testLazyDispatchFindsListenersForParents(): void
    {
        $event = service(EventDispatcher::class)->lazyDispatch(
            HierarchyChildEvent::class,
            fn() => new HierarchyChildEvent()
        );

        self::assertInstanceOf(HierarchyChildEvent::class, $event);
        self::assertSame(['parent at 10', 'child', 'union', 'parent', 'marker'], $event->calls);
    }
}
