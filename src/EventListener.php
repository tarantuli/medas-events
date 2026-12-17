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

/**
 * A method with the `EventListener` attribute, as an entry in the list of listeners. The service it's on is only
 * created when the listener is called for the first time.
 *
 * @notFor Marking a method as a listener; the attribute of the same name in `medas-core` does that.
 * @see \Medas\Core\Attributes\EventListener
 */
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

    /** Returns the method in a readable form, such as `App\Mailer::onSignUp()`. It's also used to recognise a listener. */
    public function classAndMethod(): string
    {
        return $this->className . '::' . $this->methodName . '()';
    }
}
