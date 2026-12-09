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
     * The root HTTP route pattern is represented by an empty segmented routing pattern.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Pattern::canonicalSegments() To retrieve canonical URI segments.
     * @uses \FireHub\Runtime\Str\SB\Regex::match() To identify named parameter segments.
     *
     * @param \FireHub\Adapter\HTTP\Router\Pattern $pattern <p>
     * Validated HTTP route pattern.
     * </p>
     * @param array<non-empty-string, \FireHub\Core\Boundary\Routing\Constraint<scalar>> $constraints <p>
     * Constraints associated with named route parameters.
     * </p>
     *
     * @return \FireHub\Routing\Pattern\Segmented Compiled routing pattern.
     */
    public function compile (Pattern $pattern, array $constraints = []):Segmented {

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