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

use Medas\Core\Interfaces\EventListener as EventListenerInterface;

class EventListener implements EventListenerInterface
{
    private \Closure $callable;

    public function __construct(
        private readonly string $eventName,
        private readonly string $className,
        private readonly string $methodName,
        private readonly int    $priority = 0,
    )
    {
    }

    public function eventName(): string
    {
        return $this->eventName;
    }

    public function priority(): int
    {
        return $this->priority;
    }

    public function callable(): callable
    {
        if (!isset($this->callable)) {
            $this->callable = new \ReflectionMethod(
                $this->className,
                $this->methodName
            )->getClosure(sm()->resolve($this->className));
        }

        return $this->callable;
    }

    public function classAndMethod(): string
    {
        return $this->className . '::' . $this->methodName . '()';
    }
}
