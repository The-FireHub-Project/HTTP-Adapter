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
use FireHub\Adapter\HTTP\Negotiation\Selection;

/**
 * ### HTTP response resolver contract
 *
 * Defines the contract for resolving action execution results into HTTP responses.
 *
 * Response resolvers determine whether a result can be transformed into an HTTP response, optionally considering a
 * selected content negotiation representation.
 *
 * When a negotiation selection is provided, the resolver must support the selected representation characteristics
 * for which it is responsible.
 *
 * When no negotiation selection is provided, the resolver may use its default representation.
 *
 * Response resolvers do not perform content negotiation or apply content-coding transformations.
 * @since 1.0.0
 */
interface Resolver {

    /**
     * ### Determines whether an action result can be resolved
     *
     * When providing a negotiation selection, the resolver must support both the action result and the selected
     * representation characteristics.
     *
     * When no negotiation selection is provided, the resolver determines whether the action result can be resolved
     * using its default representation.
     *
     * This operation must not generate an HTTP response or modify the action result.
     * @since 1.0.0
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
    public function supports (mixed $result, ?Selection $selection = null):bool;

    /**
     * ### Resolves an action result into an HTTP response
     *
     * Generates an HTTP response from the supplied action result.
     *
     * When a negotiation selection is provided, the generated response must conform to the selected representation
     * characteristics for which the resolver is responsible.
     *
     * When no negotiation selection is provided, the resolver may generate its default representation.
     *
     * Content coding transformations are performed separately from response resolution.
     * @since 1.0.0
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
     * @return \FireHub\Adapter\HTTP\Response Resolved HTTP response.
     */
    public function resolve (mixed $result, ExecutionContext $context, ?Selection $selection = null):Response;

}