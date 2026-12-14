<?php

declare(strict_types=1);

namespace Medas\EventsTest\MockUps;

class HierarchyParentEvent
{
    /** @var string[] The listeners that ran, in order */
    public array $calls = [];
}
