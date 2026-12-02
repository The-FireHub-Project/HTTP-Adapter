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

namespace FireHub\Adapter\HTTP\Response\Resolver;

use FireHub\Adapter\HTTP\ {
    ExecutionContext, Response
};
use FireHub\Adapter\HTTP\Response\Resolver;
use FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException;
use FireHub\Runtime;

/**
 * ### Ordered chain of HTTP response resolvers
 *
 * Combines multiple response resolvers into a single response resolution mechanism.
 *
 * Existing HTTP responses are returned unchanged without invoking any registered resolver.
 *
 * Other action results are resolved using the first registered resolver that supports the supplied result.
 *
 * Resolvers are evaluated in their registration order. Exceptions thrown by a selected resolver are propagated
 * without attempting resolution through later resolvers.
 *
 * The chain may contain no registered resolvers, in which case only existing HTTP responses are supported.
 *
 * <code>
 * $chain = new Chain(
 *     $view_resolver,
 *     $document_resolver
 * );
 *
 * $response = $chain->resolve($result, $context);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Chain implements Resolver {

    /**
     * ### Registered response resolvers
     * @since 1.0.0
     *
     * @var list<\FireHub\Adapter\HTTP\Response\Resolver>
     */
    private array $resolvers;

    /**
     * ### Constructor
     *
     * Registers response resolvers in their supplied order.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize the registered resolver collection.
     *
     * @param \FireHub\Adapter\HTTP\Response\Resolver ...$resolvers <p>
     * Response resolvers evaluated in their registration order.
     * </p>
     *
     * @return void
     */
    public function __construct (Resolver ...$resolvers) {

        $this->resolvers = Runtime\Arr\Access::values($resolvers);

    }

    /**
     * ### Determines whether the result is supported
     *
     * Existing HTTP responses are always supported.
     *
     * Other results are supported when at least one registered resolver can convert them into an HTTP response.
     *
     * <code>
     * if ($chain->supports($result))
     *     $response = $chain->resolve($result, $context);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::find() To locate a compatible response resolver.
     *
     * @param mixed $result <p>
     * Result returned by a route handler.
     * </p>
     *
     * @return bool True if the result is supported, false otherwise.
     */
    public function supports (mixed $result):bool {

        return $result instanceof Response || $this->find($result) !== null;

    }

    /**
     * ### Resolves the result into an HTTP response
     *
     * Returns existing HTTP responses unchanged or delegates response resolution to the first compatible resolver.
     *
     * Exceptions thrown during response resolution are propagated to the caller.
     *
     * <code>
     * $response = $chain->resolve(
     *     $result,
     *     $context
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::find() To locate a compatible response resolver.
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::resolve() To convert the supported result.
     * @uses \FireHub\Runtime\Data::getDebugType() To provide the unsupported result type in the exception context.
     *
     * @param mixed $result <p>
     * Result returned by a route handler.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If no registered
     * resolver supports the supplied result.
     *
     * @return \FireHub\Adapter\HTTP\Response Resolved HTTP response.
     */
    public function resolve (mixed $result, ExecutionContext $context):Response {

        if ($result instanceof Response)
            return $result;

        $resolver = $this->find($result) ?? throw new UnsupportedResultException(
            context: [
                'type' => Runtime\Data::getDebugType($result)
            ]
        );

        return $resolver->resolve($result, $context);

    }

    /**
     * ### Finds the first compatible response resolver
     *
     * Evaluates registered response resolvers in their registration order and returns the first resolver that
     * supports the supplied result.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::supports() To determine whether a resolver supports the result.
     *
     * @param mixed $result <p>
     * Result returned by a route handler.
     * </p>
     *
     * @return null|\FireHub\Adapter\HTTP\Response\Resolver First compatible resolver or null if none is available.
     */
    private function find (mixed $result):?Resolver {

        foreach ($this->resolvers as $resolver)
            if ($resolver->supports($result))
                return $resolver;

        return null;

    }

}