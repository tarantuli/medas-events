<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\Events\Exceptions;

use Medas\Core\Exceptions\BaseException;

class FirstParameterOfEventListenerIsNotAClass extends BaseException
{
    public function __construct(\ReflectionMethod $method)
    {
        parent::__construct($method->class . '::' . $method->name);
    }

    public function pattern(): string
    {
        return 'first parameter (if any) of event listener %s is not a class';
    }
}
