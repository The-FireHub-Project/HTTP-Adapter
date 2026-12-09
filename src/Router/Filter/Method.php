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

namespace FireHub\Adapter\HTTP\Router\Filter;

use FireHub\Core\Boundary\Routing\ {
    CandidateFilter, Route as RouteContract, Input as InputContract
};
use FireHub\Adapter\HTTP\Router\ {
    Route, Input
};

/**
 * ### Filters routing candidates by HTTP request method
 *
 * Determines whether an HTTP route is eligible for matching by comparing its registered request method with the
 * method represented by the HTTP routing input.
 *
 * Both standard and custom HTTP request methods are supported through their textual method tokens.
 *
 * Method comparison is case-sensitive and does not perform implicit method substitution.
 *
 * HEAD fallback and automatic OPTIONS handling remain the responsibility of the HTTP routing coordinator.
 * @since 1.0.0
 *
 * @implements \FireHub\Core\Boundary\Routing\CandidateFilter<
 *     \FireHub\Adapter\HTTP\Router\Route,
 *     \FireHub\Adapter\HTTP\Router\Input
 * >
 */
final readonly class Method implements CandidateFilter {

    /**
     * @inheritDoc
     *
     * <code>
     * $filter = new Method;
     *
     * $filter->accepts($route, $input);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Route::method() To retrieve the registered HTTP request method.
     * @uses \FireHub\Adapter\HTTP\Router\Input::method() To retrieve the input HTTP request method.
     * @uses \FireHub\Adapter\HTTP\Request\Method::value() To compare HTTP request method tokens.
     *
     * @param \FireHub\Adapter\HTTP\Router\Route $route <p>
     * HTTP routing candidate to evaluate.
     * </p>
     * @param \FireHub\Adapter\HTTP\Router\Input $input <p>
     * HTTP routing input associated with the candidate evaluation.
     * </p>
     *
     * @return bool True if the HTTP request methods match, false otherwise.
     */
    public function accepts (RouteContract $route, InputContract $input):bool {

        return $route->method()->value() === $input->method()->value();

    }

}