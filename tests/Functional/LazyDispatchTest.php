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
use Medas\EventsTest\MockUps\{LazyDispatchWithListener, LazyDispatchWithoutListener};
use PHPUnit\Framework\TestCase;

class LazyDispatchTest extends TestCase
{
    public function testDispatchWithListener(): void
    {
        $result = service(EventDispatcher::class)->lazyDispatch(
            LazyDispatchWithListener::class,
            fn() => new LazyDispatchWithListener()
        );

        self::assertInstanceOf(LazyDispatchWithListener::class, $result);
        self::assertTrue($result->touchedByListener);
    }

    public function testDispatchWithoutListener(): void
    {
        $result = service(EventDispatcher::class)->lazyDispatch(
            LazyDispatchWithoutListener::class,
            fn() => new LazyDispatchWithoutListener()
        );

        self::assertNull($result);
    }
}
