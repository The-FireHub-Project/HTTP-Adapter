<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=7.4
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Response;

use FireHub\Adapter\HTTP\ {
    ExecutionContext, Response
};

/**
 * ### Contract for HTTP response resolvers
 *
 * Defines a mechanism for converting supported action results into HTTP responses.
 *
 * Response resolvers allow external packages to integrate their result types into the HTTP execution pipeline
 * without introducing dependencies on their implementations within the HTTP adapter.
 *
 * Implementations determine whether a result is supported before converting it into an HTTP response.
 *
 * Response resolution may use the current HTTP execution context to access request-specific information and scoped
 * dependencies.
 * @since 1.0.0
 */
interface Resolver {

    /**
     * ### Determines whether the result is supported
     *
     * Determines whether the resolver can convert the supplied result into an HTTP response.
     *
     * This operation should not perform response conversion or modify the supplied result
     * @since 1.0.0
     *
     * @param mixed $result <p>
     * Result returned by a route handler.
     * </p>
     *
     * @return bool True if the result is supported, false otherwise.
     */
    public function supports (mixed $result):bool;

    /**
     * ### Resolves the result into an HTTP response
     *
     * Converts a supported action result into an HTTP response using the current HTTP execution context.
     *
     * Implementations must reject unsupported results rather than silently converting them into an unrelated
     * response representation.
     * @since 1.0.0
     *
     * @param mixed $result <p>
     * Supported result returned by a route handler.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Response Resolved HTTP response.
     */
    public function resolve (mixed $result, ExecutionContext $context):Response;

}