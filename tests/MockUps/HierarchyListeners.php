<?php

declare(strict_types=1);

namespace Medas\EventsTest\MockUps;

use Medas\Core\Attributes\{EventListener, Service};

#[Service]
readonly class HierarchyListeners
{
    #[EventListener]
    public function forParent(HierarchyParentEvent $event): void
    {
        $event->calls[] = 'parent';
    }

    #[EventListener(priority: 10)]
    public function forParentFirst(HierarchyParentEvent $event): void
    {
        $event->calls[] = 'parent at 10';
    }

    #[EventListener]
    public function forChild(HierarchyChildEvent $event): void
    {
        $event->calls[] = 'child';
    }

    #[EventListener]
    public function forParentOrChild(HierarchyParentEvent|HierarchyChildEvent $event): void
    {
        $event->calls[] = 'union';
    }

    #[EventListener]
    public function forMarker(HierarchyMarker $event): void
    {
        $event->calls[] = 'marker';
    }
}
