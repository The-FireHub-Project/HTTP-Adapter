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
use FireHub\Adapter\HTTP\Negotiation\Selection;
use FireHub\Adapter\HTTP\Response\Resolver;
use FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException;
use FireHub\Runtime;

/**
 * ### HTTP response resolver chain
 *
 * Resolves action execution results by delegating response generation to the first compatible resolver.
 *
 * Resolver compatibility is determined by the action result and the optional content negotiation selection.
 *
 * Resolvers are evaluated in their original registration order.
 *
 * Existing HTTP responses are returned unchanged without invoking registered resolvers.
 *
 * This chain does not perform content negotiation, modify selected representations, or apply response metadata.
 *
 * <code>
 * $chain = new Chain($view_resolver, $json_resolver);
 *
 * $response = $chain->resolve($result, $context, $selection);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Chain implements Resolver {

    /**
     * ### Registered response resolvers
     *
     * Resolvers are stored in their original registration order.
     * @since 1.0.0
     *
     * @var list<\FireHub\Adapter\HTTP\Response\Resolver>
     */
    private array $resolvers;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize resolver registration order.
     *
     * @param \FireHub\Adapter\HTTP\Response\Resolver ...$resolvers <p>
     * Response resolvers in descending order of resolution precedence.
     * </p>
     *
     * @return void
     */
    public function __construct (Resolver ...$resolvers) {

        $this->resolvers = Runtime\Arr\Access::values($resolvers);

    }

    /**
     * ### Determines whether an action result can be resolved
     *
     * Existing HTTP responses are always supported.
     *
     * Other action results are supported when at least one registered resolver supports both the result and the
     * optional negotiation selection.
     *
     * <code>
     * $chain->supports($result);
     *
     * $chain->supports($result, $selection);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Resolver\Chain::find() To find a compatible resolver.
     *
     * @param mixed $result <p>
     * Action execution result.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Negotiation\Selection $selection [optional] <p>
     * Selected HTTP representation, or null to use the default representation.
     * </p>
     *
     * @return bool True if the action result can be resolved, false otherwise.
     */
    public function supports (mixed $result, ?Selection $selection = null):bool {

        return $result instanceof Response
            || $this->find($result, $selection) !== null;

    }

    /**
     * ### Resolves an action result into an HTTP response
     *
     * Existing HTTP responses are returned unchanged.
     *
     * Other action results are delegated to the first registered resolver supporting both the result and the
     * optional negotiation selection.
     *
     * Exceptions thrown by the selected resolver are propagated without attempting alternative resolvers.
     *
     * <code>
     * $response = $chain->resolve($result, $context);
     *
     * $response = $chain->resolve($result, $context, $selection);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Resolver\Chain::find() To find a compatible resolver.
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::resolve() To generate the HTTP response.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Selection::mediaType() To retrieve the selected media type.
     *
     * @param mixed $result <p>
     * Action execution result.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Negotiation\Selection $selection [optional] <p>
     * Selected HTTP representation, or null to use the default representation.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If no registered resolver
     * supports the action result and the optional negotiation selection.
     *
     * @return \FireHub\Adapter\HTTP\Response Resolved HTTP response.
     */
    public function resolve (mixed $result, ExecutionContext $context, ?Selection $selection = null):Response {

        if ($result instanceof Response)
            return $result;

        $resolver = $this->find($result, $selection)
            ?? throw new UnsupportedResultException(
                context: [
                    'type' => get_debug_type($result),
                    'media_type' => $selection?->mediaType()->value()
                ]
            );

        return $resolver->resolve($result, $context, $selection);

    }

    /**
     * ### Finds the first compatible response resolver
     *
     * Registered resolvers are evaluated in their original registration order.
     *
     * Both the action result and the optional negotiation selection are considered when determining resolver
     * compatibility.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::supports() To determine resolver compatibility.
     *
     * @param mixed $result <p>
     * Action execution result.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Negotiation\Selection $selection <p>
     * Selected HTTP representation, or null to use the default representation.
     * </p>
     *
     * @return null|\FireHub\Adapter\HTTP\Response\Resolver First compatible resolver, or null if none exists.
     */
    private function find (mixed $result, ?Selection $selection):?Resolver {

        foreach ($this->resolvers as $resolver)
            if ($resolver->supports($result, $selection))
                return $resolver;

        return null;

    }

}