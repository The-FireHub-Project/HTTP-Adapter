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
use FireHub\Adapter\HTTP\Response\Html as HtmlResponse;
use FireHub\Adapter\HTTP\Response\Status;
use FireHub\Adapter\HTTP\Response\Status\Standard;

/**
 * ### HTML HTTP response factory
 *
 * Creates HTTP responses containing prepared HTML content.
 *
 * The factory preserves the supplied HTTP body and delegates content type assignment to the HTML response
 * implementation.
 *
 * No template rendering, HTML escaping, or content sanitization is performed.
 * @since 1.0.0
 */
final readonly class Html implements Factory {

    /**
     * {@inheritDoc}
     *
     * <code>
     * $factory = new Html;
     *
     * $response = $factory->create(
     *     new \FireHub\Adapter\HTTP\Body\Str('<h1>Hello FireHub!</h1>')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Html Created HTML HTTP response.
     */
    public function create (Body $body, Status $status = Standard::OK, ?Headers $headers = null):HtmlResponse {

        return new HtmlResponse(
            $body,
            $status,
            $headers
        );

    }

}