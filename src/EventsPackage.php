<?php

declare(strict_types=1);

namespace Medas\Events;

use Medas\Core\{AsSingleton, BasePackage, Interfaces\ServiceConfigBuilder};

class EventsPackage extends BasePackage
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

    public function initialize(ServiceConfigBuilder $config): void
    {
        $config->addManualBinding(EventDispatcher::class, 'isDev', $config->isDev);
    }
}
