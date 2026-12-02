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

namespace FireHub\Adapter\HTTP\Response\Factory;

use FireHub\Adapter\HTTP\Body;
use FireHub\Adapter\HTTP\Response\Factory;
use FireHub\Adapter\HTTP\Response\Headers;
use FireHub\Adapter\HTTP\Response\Json as JsonResponse;
use FireHub\Adapter\HTTP\Response\Status;
use FireHub\Adapter\HTTP\Response\Status\Standard;

/**
 * ### JSON HTTP response factory
 *
 * Creates HTTP responses containing prepared JSON content.
 *
 * The factory preserves the supplied HTTP body and delegates content type assignment to the JSON response
 * implementation.
 *
 * No JSON serialization, encoding, or content validation is performed.
 *
 * The caller is responsible for supplying valid UTF-8 encoded JSON content.
 * @since 1.0.0
 */
final readonly class Json implements Factory {

    /**
     * {@inheritDoc}
     *
     * <code>
     * $factory = new Json;
     *
     * $response = $factory->create(
     *     new \FireHub\Adapter\HTTP\Body\Str('{"id":1,"name":"FireHub"}')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Json Created JSON HTTP response.
     */
    public function create (Body $body, Status $status = Standard::OK, ?Headers $headers = null):JsonResponse {

        return new JsonResponse(
            $body,
            $status,
            $headers
        );

    }

}