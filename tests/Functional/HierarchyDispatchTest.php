<?php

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
