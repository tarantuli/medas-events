<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\Events\Listeners;

use Medas\Core\Attributes\Service;
use Medas\Events\Exceptions\FirstParameterOfEventListenerIsNotAClass;

/**
 * Finds out which events a listener method is for, from the type of its first parameter.
 */
#[Service]
class FirstParameterTypesFinder
{
    /**
     * Returns the class or interface the method asks for, or each of them for a union type. Other types in a union,
     * like `null`, are ignored.
     *
     * @return string[]
     * @throws FirstParameterOfEventListenerIsNotAClass When there's no parameter, or its type isn't a class or
     *                                                  interface. An intersection type like `EventA&EventB` isn't
     *                                                  supported either.
     */
    public function find(\ReflectionMethod $method): array
    {
        if ($method->getNumberOfParameters() < 1) {
            throw new FirstParameterOfEventListenerIsNotAClass($method);
        }

        $type = $method->getParameters()[0]->getType();

        if ($type === null) {
            throw new FirstParameterOfEventListenerIsNotAClass($method);
        }

        if ($type instanceof \ReflectionNamedType) {
            if ($type->isBuiltin()) {
                throw new FirstParameterOfEventListenerIsNotAClass($method);
            }

            return [$type->getName()];
        }

        if ($type instanceof \ReflectionUnionType) {
            $types = [];

            foreach ($type->getTypes() as $subType) {
                if (!$subType instanceof \ReflectionNamedType || $subType->isBuiltin()) {
                    continue;
                }

                $types[] = $subType->getName();
            }

            if (!$types) {
                throw new FirstParameterOfEventListenerIsNotAClass($method);
            }

            return $types;
        }

        // ReflectionIntersectionType (TypeA&TypeB) cannot be dispatched by a single
        // event class name, so it is treated as an unsupported configuration.
        throw new FirstParameterOfEventListenerIsNotAClass($method);
    }
}
