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

namespace FireHub\Adapter\HTTP\Router;

use FireHub\Core\Boundary\Routing\Storage;
use FireHub\Adapter\HTTP\Router\Pattern\Specificity;
use FireHub\Routing\ {
    Storage\Map, Matcher\Segmented, Router
};

/**
 * ### Creates routing engines configured for HTTP routing
 *
 * Provides the default routing engine configuration required by the HTTP adapter.
 *
 * HTTP route patterns are evaluated using segmented pattern matching with a forward slash as the segment separator.
 *
 * Route storage may be supplied explicitly to customize candidate indexing and route registration behavior.
 *
 * When no storage implementation is supplied, map-based routing storage is used.
 *
 * <code>
 * $factory = new EngineFactory;
 *
 * $engine = $factory->create();
 * </code>
 *
 * @since 1.0.0
 */
final readonly class EngineFactory {

    /**
     * ### Creates an HTTP routing engine
     *
     * Configures a transport-independent routing engine with the storage and matching strategies required for HTTP
     * route evaluation.
     * @since 1.0.0
     *
     * @param null|\FireHub\Core\Boundary\Routing\Storage<\FireHub\Adapter\HTTP\Router\Route, \FireHub\Adapter\HTTP\Router\Input> $storage <p>
     * Routing storage strategy, or null to use the default map-based storage.
     * </p>
     *
     * @return \FireHub\Routing\Router<
     *     \FireHub\Adapter\HTTP\Router\Route,
     *     \FireHub\Adapter\HTTP\Router\Input
     * > Configured HTTP routing engine.
     */
    public function create (?Storage $storage = null):Router {

        if ($storage === null) {

            /** @var \FireHub\Routing\Storage\Map<\FireHub\Adapter\HTTP\Router\Route> $default_storage */
            $default_storage = new Map;

            $storage = $default_storage;

        }

        return new Router(
            $storage,
            new Specificity,
            new Segmented('/')
        );

    }

}