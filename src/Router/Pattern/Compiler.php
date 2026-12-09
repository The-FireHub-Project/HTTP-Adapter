<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.2
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Router\Pattern;

use FireHub\Adapter\HTTP\Router\Pattern;
use FireHub\Routing\Pattern\Segmented;
use FireHub\Routing\Pattern\Segment\ {
    Literal, Parameter
};
use FireHub\Routing\Route\Parameter\Name;
use FireHub\Adapter\HTTP\Router\Exception\InvalidRouteConstraintException;
use FireHub\Runtime;

/**
 * ### Compiles HTTP route patterns into transport-independent routing patterns
 *
 * Transforms validated HTTP route patterns into structural routing representations understood by the routing engine.
 *
 * Literal URI segments retain their canonical representation, while named parameter segments are associated with
 * their corresponding routing constraints.
 *
 * Compilation operates independently of route registration, request matching, and handler execution.
 * @since 1.0.0
 */
final readonly class Compiler {

    /**
     * ### Compiles an HTTP route pattern
     *
     * Converts canonical HTTP route pattern segments into literal and named parameter routing segments.
     *
     * Named parameters are associated with their corresponding constraints when available.
     *
     * Every configured constraint must reference an existing route parameter.
     *
     * The root HTTP route pattern is represented by an empty segmented routing pattern.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Pattern::parameters() To retrieve declared route parameters.
     * @uses \FireHub\Adapter\HTTP\Router\Pattern::canonicalSegments() To retrieve canonical URI segments.
     * @uses \FireHub\Runtime\Arr\Inspection::inArray() To validate route parameter references.
     * @uses \FireHub\Runtime\Str\SB\Regex::match() To identify named parameter segments.
     * @uses \FireHub\Runtime\Str\SB\Access::part() To extract route parameter names.
     *
     * @param \FireHub\Adapter\HTTP\Router\Pattern $pattern <p>
     * Validated HTTP route pattern.
     * </p>
     * @param array<non-empty-string, \FireHub\Core\Boundary\Routing\Constraint<scalar>> $constraints <p>
     * Constraints associated with named route parameters.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteConstraintException If a constraint references
     * an undefined route parameter.
     *
     * @return \FireHub\Routing\Pattern\Segmented Compiled routing pattern.
     */
    public function compile (Pattern $pattern, array $constraints = []):Segmented {

        foreach ($constraints as $parameter => $constraint)
            if (!Runtime\Arr\Inspection::inArray(
                $pattern->parameters(),
                $parameter
            )) throw new InvalidRouteConstraintException(
                "Route parameter '$parameter' does not exist."
            );

        $segments = [];

        foreach ($pattern->canonicalSegments() as $segment) {

            if (Runtime\Str\SB\Regex::match('/\A\{[A-Za-z_][A-Za-z0-9_]*}\z/', $segment)) {

                /** @var non-empty-string $value */
                $value = Runtime\Str\SB\Access::part($segment, 1, -1);

                $name = new Name($value);

                $segments[] = new Parameter(
                    $name,
                    $constraints[$name->value()] ?? null
                );

            } else

                $segments[] = new Literal($segment);

        }

        return new Segmented(...$segments);

    }

}