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
use FireHub\Adapter\HTTP\Response\Status;
use FireHub\Adapter\HTTP\Response\Status\Standard;
use FireHub\Adapter\HTTP\Response\Text as TextResponse;

/**
 * ### Plain text HTTP response factory
 *
 * Creates HTTP responses containing prepared plain text content.
 *
 * The factory preserves the supplied HTTP body and delegates content type assignment to the plain text response
 * implementation.
 *
 * No character encoding conversion or content transformation is performed.
 * @since 1.0.0
 */
final readonly class Text implements Factory {

    /**
     * {@inheritDoc}
     *
     * <code>
     * $factory = new Text;
     *
     * $response = $factory->create(
     *     new \FireHub\Adapter\HTTP\Body\Str('Hello FireHub!')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Text Created plain text HTTP response.
     */
    public function create (Body $body, Status $status = Standard::OK, ?Headers $headers = null):TextResponse {

        return new TextResponse(
            $body,
            $status,
            $headers
        );

    }

}