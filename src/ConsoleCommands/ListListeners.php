<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\Events\ConsoleCommands;

use Medas\Console\{
    Commands\BaseConsoleCommand,
    Commands\CommandInput,
    Commands\ConsoleCommandGroup,
    Formats\SafeColor,
    Printer,
    Text
};
use Medas\Core\{Attributes\Service, CallableDescriber};
use Medas\Events\{EventListener, Listeners\ListenerManager};

/**
 * Console command `events:list-listeners` (aliases `event-listeners` and `listeners`): prints every event type with its
 * listeners, in the order in which they run. A priority is only printed when it isn't zero.
 *
 * A listener is listed under the type it asks for. So one for a parent class or an interface isn't repeated under every
 * event it also gets.
 */
#[Service]
readonly class ListListeners extends BaseConsoleCommand
{
    public function __construct(
        /** Describes listeners that aren't a method with the attribute. */
        private CallableDescriber $callableDescriber,

        /** The `events` group this command is listed under. */
        private EventsGroup       $group,

        /** Has the listeners. */
        private ListenerManager   $listenerManager,

        /** Prints the list. */
        private Printer           $printer,
    )
    {
    }

    public function group(): ConsoleCommandGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'list-listeners';
    }

    public function aliases(): array
    {
        return ['event-listeners', 'listeners'];
    }

    public function description(): string
    {
        return 'List all registered event listeners';
    }

    public function process(CommandInput $input): void
    {
        $allListeners = $this->listenerManager->getListeners();

        ksort($allListeners);

        foreach ($allListeners as $eventType => $listeners) {
            $this->printer->printLine(Text::create($eventType, SafeColor::Yellow));

            $descriptions = [];
            $priorities = [];

            foreach ($listeners as $listener) {
                $descriptions[] = $listener instanceof EventListener
                    ? $listener->classAndMethod()
                    : $this->callableDescriber->describe($listener);

                $priorities[] = $listener->priority();
            }

            foreach ($descriptions as $index => $description) {
                $blocks = [Text::create('   ' . $description, SafeColor::Green)];

                if ($priorities[$index] !== 0) {
                    $blocks[] = Text::create(' at priority ');
                    $blocks[] = Text::create((string) $priorities[$index], SafeColor::Cyan);
                }

                $this->printer->printLine(...$blocks);
            }

            $this->printer->printEol();
        }
    }
}
