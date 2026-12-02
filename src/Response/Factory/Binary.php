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
use FireHub\Adapter\HTTP\Response\Binary as BinaryResponse;
use FireHub\Adapter\HTTP\Response\Factory;
use FireHub\Adapter\HTTP\Response\Headers;
use FireHub\Adapter\HTTP\Response\Status;
use FireHub\Adapter\HTTP\Response\Status\Standard;

/**
 * ### Binary HTTP response factory
 *
 * Creates HTTP responses containing arbitrary binary content.
 *
 * The factory preserves the supplied HTTP body and delegates content type assignment to the binary response
 * implementation.
 *
 * No content encoding, media type detection, or content validation is performed.
 * @since 1.0.0
 */
final readonly class Binary implements Factory {

    /**
     * {@inheritDoc}
     *
     * <code>
     * $factory = new Binary;
     *
     * $response = $factory->create(
     *     new \FireHub\Adapter\HTTP\Body\Str("\x00\x01\x02\xFF")
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Binary Created binary HTTP response.
     */
    public function create (Body $body, Status $status = Standard::OK, ?Headers $headers = null):BinaryResponse {

        return new BinaryResponse(
            $body,
            $status,
            $headers
        );

    }

}