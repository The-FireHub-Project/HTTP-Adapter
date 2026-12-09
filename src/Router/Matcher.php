<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Router;

use FireHub\Core\Boundary\Routing\MatchResult;
use FireHub\Adapter\HTTP\Request\ {
    Method\Standard, Method
};
use FireHub\Adapter\HTTP\Router\Filter\Method as MethodFilter;
use FireHub\Adapter\HTTP\Router\Pattern\Specificity;
use FireHub\Foundation\Uri\Component\Path;
use FireHub\Routing\Router;

/**
 * ### Matches HTTP requests against registered routes
 *
 * Coordinates transport-independent route matching with HTTP-specific route selection rules.
 *
 * Route patterns are evaluated independently of HTTP request methods. Only routes with the highest pattern
 * specificity participate in HTTP method selection.
 *
 * Explicit HEAD routes take precedence over implicit GET fallback.
 *
 * Parameter extraction, constraint validation, and parameter conversion are delegated to the underlying routing engine.
 *
 * The matcher does not execute route handlers or generate HTTP responses.
 *
 * <code>
 * $matcher = new Matcher($engine);
 *
 * $match = $matcher->match(
 *     Standard::GET,
 *     new Path('/users/123')
 * );
 *
 * $match?->parameter('id');
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Matcher {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Routing\Router<\FireHub\Adapter\HTTP\Router\Route, \FireHub\Adapter\HTTP\Router\Input> $engine <p>
     * Transport-independent routing engine.
     * </p>
     * @param \FireHub\Adapter\HTTP\Router\Pattern\Specificity $specificity [optional] <p>
     * HTTP route pattern specificity comparison strategy.
     * </p>
     * @param \FireHub\Adapter\HTTP\Router\Filter\Method $filter [optional] <p>
     * HTTP request method candidate filter.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Router $engine,
        private Specificity $specificity = new Specificity,
        private MethodFilter $filter = new MethodFilter
    ) {}

    /**
     * ### Matches an HTTP request
     *
     * Resolves the most specific route matching the supplied HTTP request method and URI path.
     *
     * HEAD requests fall back to a matching GET route when no explicit HEAD route is available among the most
     * specific matching routes.
     *
     * Successful routing results are returned directly without reconstructing the matched route or its parameters.
     * @since 1.0.0
     *
     * @uses self::bestMatches() To retrieve the most specific matching routes.
     * @uses \FireHub\Adapter\HTTP\Router\Filter\Method::accepts() To evaluate HTTP request methods.
     * @uses \FireHub\Adapter\HTTP\Request\Method::value() To determine whether HEAD fallback is applicable.
     *
     * @param \FireHub\Adapter\HTTP\Request\Method $method <p>
     * HTTP request method.
     * </p>
     * @param \FireHub\Foundation\Uri\Component\Path<string> $path <p>
     * HTTP request path.
     * </p>
     *
     * @return null|\FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> Successful HTTP
     * route match, or null if no route matches.
     */
    public function match (Method $method, Path $path):?MatchResult {

        $input = new Input($method, $path);

        $matches = $this->bestMatches($input);

        foreach ($matches as $match)
            if ($this->filter->accepts($match->route(), $input))
                return $match;

        if ($method->value() !== Standard::HEAD->value)
            return null;

        $fallback = new Input(Standard::GET, $path);

        foreach ($matches as $match)
            if ($this->filter->accepts($match->route(), $fallback))
                return $match;

        return null;

    }

    /**
     * ### Gets allowed HTTP methods for a request path
     *
     * Returns explicitly registered HTTP request methods associated with the most specific matching route patterns.
     *
     * Implicit HEAD and OPTIONS methods are not included.
     * @since 1.0.0
     *
     * @uses self::bestMatches() To retrieve the most specific matching routes.
     * @uses \FireHub\Adapter\HTTP\Request\Method::value() To identify duplicate HTTP request methods.
     *
     * @param \FireHub\Foundation\Uri\Component\Path<string> $path <p>
     * HTTP request path.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Request\Method> Explicitly registered HTTP request methods.
     */
    public function allowedMethods (Path $path):array {

        $methods = []; $seen = [];

        foreach ($this->bestMatches(new Input(Standard::GET, $path)) as $match) {

            $method = $match->route()->method();

            $name = $method->value();

            if (isset($seen[$name]))
                continue;

            $seen[$name] = true;

            $methods[] = $method;

        }

        return $methods;

    }

    /**
     * ### Gets the most specific matching routes
     *
     * Evaluates registered route patterns independently of HTTP request methods and retains all successful matches
     * sharing the highest pattern specificity.
     * @since 1.0.0
     *
     * @uses \FireHub\Routing\Router::matchAll() To retrieve successful routing matches.
     * @uses \FireHub\Adapter\HTTP\Router\Pattern\Specificity::compare() To compare route pattern specificity.
     *
     * @param \FireHub\Adapter\HTTP\Router\Input $input <p>
     * HTTP routing input.
     * </p>
     *
     * @return list<\FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route>>
     * Most specific matching routes.
     */
    private function bestMatches (Input $input):array {

        $best = null;
        $matches = [];

        foreach ($this->engine->matchAll($input) as $match) {

            if ($best === null) {

                $best = $match;
                $matches = [$match];

                continue;

            }

            $comparison = $this->specificity->compare(
                $match->route()->pattern(),
                $best->route()->pattern()
            );

            if ($comparison > 0) {

                $best = $match;
                $matches = [$match];

            } else if ($comparison === 0)

                $matches[] = $match;

        }

        return $matches;

    }

}