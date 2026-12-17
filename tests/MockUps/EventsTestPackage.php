<?php

declare(strict_types=1);

namespace Medas\EventsTest\MockUps;

use Medas\Core\{AsSingleton, BasePackage};

class EventsTestPackage extends BasePackage
{
    use AsSingleton;

    public function dependencies(): array
    {
        return [];
    }

    public function sourceDirectory(): string
    {
        return __DIR__;
    }

    public function isTestPackage(): bool
    {
        return true;
    }
}
