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

use FireHub\Core\Boundary\Routing\ {
    Pattern, SpecificityComparator
};
use FireHub\Routing\Pattern\Segmented;
use FireHub\Routing\Pattern\Segment\Literal;
use FireHub\Routing\Pattern\Specificity as RoutingSpecificity;

/**
 * ### Compares HTTP route pattern specificity
 *
 * Determines relative HTTP route pattern specificity by comparing corresponding segments from left to right.
 *
 * Literal segments take precedence over parameter segments.
 *
 * Parameter constraints do not affect HTTP route pattern specificity, allowing different HTTP request methods to
 * share the same structural route priority.
 *
 * Unsupported pattern representations are evaluated using the default routing specificity strategy.
 * @since 1.0.0
 */
final readonly class Specificity implements SpecificityComparator {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Routing\Pattern\Segmented::segments() To retrieve routing pattern segments.
     * @uses \FireHub\Routing\Pattern\Specificity::compare() To compare unsupported pattern representations.
     */
    public function compare (Pattern $first, Pattern $second):int {

        if (
            !$first instanceof Segmented
            || !$second instanceof Segmented
            || $first->hasWildcard()
            || $second->hasWildcard()
        ) return new RoutingSpecificity()->compare(
            $first,
            $second
        );

        $first_segments = $first->segments();
        $second_segments = $second->segments();

        foreach ($first_segments as $index => $segment) {

            if (!isset($second_segments[$index]))
                break;

            $comparison = ($segment instanceof Literal)
                <=> ($second_segments[$index] instanceof Literal);

            if ($comparison !== 0)
                return $comparison;

        }

        return 0;

    }

}