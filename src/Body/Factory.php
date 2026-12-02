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

namespace FireHub\Adapter\HTTP\Body;

use FireHub\Adapter\HTTP\Body;

/**
 * ### Contract for HTTP body factories
 *
 * Defines a mechanism for creating HTTP bodies from prepared content without exposing their underlying storage
 * representation to the caller.
 *
 * Implementations determine how the supplied content is stored and made available through the HTTP body
 * abstraction.
 *
 * Body factories must preserve the supplied content without performing serialization, encoding, escaping,
 * or content negotiation.
 * @since 1.0.0
 */
interface Factory {

    /**
     * ### Creates an HTTP body from the supplied content
     *
     * Creates an HTTP body using the storage representation provided by the factory implementation.
     *
     * The supplied content may contain textual or binary data, including an empty string.
     *
     * <code>
     * $body = $factory->create('Hello FireHub!');
     * </code>
     *
     * @since 1.0.0
     *
     * @param string $content <p>
     * Prepared content to be stored within the HTTP body.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Body Created HTTP body.
     */
    public function create (string $content):Body;

}