<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.0
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Response;

use FireHub\Adapter\HTTP\Body;
use FireHub\Adapter\HTTP\Response;
use FireHub\Adapter\HTTP\Response\Status\Standard;

/**
 * ### Contract for HTTP response factories
 *
 * Defines a mechanism for creating HTTP responses from prepared HTTP message bodies.
 *
 * Implementations determine the concrete response representation and its associated default headers.
 *
 * Response factories must not perform content rendering, serialization, encoding, or content negotiation.
 *
 * The supplied HTTP body is used directly without changing its underlying storage representation.
 * @since 1.0.0
 */
interface Factory {

    /**
     * ### Creates an HTTP response
     *
     * Creates an HTTP response using the supplied body, status, and optional response headers.
     *
     * Implementations may apply representation-specific headers required by the concrete response type.
     *
     * <code>
     * $response = $factory->create($body);
     *
     * $response = $factory->create(
     *     body: $body,
     *     status: Standard::CREATED,
     *     headers: $headers
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Body $body <p>
     * Prepared HTTP message body.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Status $status [optional] <p>
     * HTTP response status.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Response\Headers $headers [optional] <p>
     * Additional HTTP response headers.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Response Created HTTP response.
     */
    public function create (Body $body, Status $status = Standard::OK, ?Headers $headers = null):Response;

}