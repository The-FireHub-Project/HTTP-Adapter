<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP;

use FireHub\Adapter\HTTP\Response\ {
    Headers, Status
};

/**
 * ### Represents an immutable HTTP response
 *
 * Encapsulates the HTTP response status, headers, and optional message body.
 *
 * Specialized response implementations may provide additional content serialization and response construction
 * behavior while preserving the common HTTP response interface.
 *
 * Response instances are immutable and independent of the underlying HTTP server or transport implementation.
 *
 * The response body may contain materialized content or provide sequential access to streaming content.
 *
 * The response object is immutable, but reading a stream-backed body may advance the underlying stream position.
 * @since 1.0.0
 */
readonly class Response {

    /**
     * ### Response headers
     * @since 1.0.0
     */
    private Headers $headers;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Headers::empty() To create an empty HTTP response headers collection.
     *
     * @param \FireHub\Adapter\HTTP\Response\Status $status <p>
     * HTTP response status.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Body $body [optional] <p>
     * HTTP response body.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Response\Headers $headers [optional] <p>
     * HTTP response headers.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Status $status,
        private ?Body $body = null,
        ?Headers $headers = null
    ) {

        $this->headers = $headers ?? Headers::empty();

    }

    /**
     * ### Returns a response with the specified status
     *
     * Creates a modified copy of the current response while preserving its concrete type, body, and headers.
     *
     * The original response remains unchanged.
     *
     * <code>
     * $response = new Response(Standard::OK);
     *
     * $created = $response->withStatus(Standard::CREATED);
     *
     * $response->status(); // Standard::OK
     * $created->status(); // Standard::CREATED
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Status $status <p>
     * HTTP response status.
     * </p>
     *
     * @return static Response with the specified status.
     */
    final public function withStatus (Status $status):static {

        return clone($this, [
            'status' => $status
        ]);

    }

    /**
     * ### Returns a response with the specified body
     *
     * Creates a modified copy of the current response with a replacement body.
     *
     * A null body represents the absence of response content.
     *
     * The response status, headers, and concrete type are preserved.
     *
     * <code>
     * $modified = $response->withBody(
     *     new \FireHub\Adapter\HTTP\Body\Str('Updated content')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @param null|\FireHub\Adapter\HTTP\Body $body <p>
     * Replacement response body, or null to remove the body.
     * </p>
     *
     * @return static Response with the specified body.
     */
    final public function withBody (?Body $body):static {

        return clone($this, [
            'body' => $body
        ]);

    }

    /**
     * ### Returns a response with the specified status and headers
     *
     * Creates a modified copy of the current response with replacement status and headers in a single operation.
     *
     * The response body and concrete type are preserved.
     *
     * <code>
     * $modified = $response->withMetadata(
     *     Standard::CREATED,
     *     $response->headers()
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Status $status <p>
     * Replacement response status.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Headers $headers <p>
     * Replacement response header collection.
     * </p>
     *
     * @return static Response with the specified status and headers.
     */
    final public function withMetadata (Status $status, Headers $headers):static {

        return clone($this, [
            'status' => $status,
            'headers' => $headers
        ]);

    }

    /**
     * ### Returns a response with the specified headers
     *
     * Creates a modified copy of the current response with a replacement header collection.
     *
     * The response status, body, and concrete type are preserved.
     *
     * <code>
     * $headers = $response->headers()->with(
     *     new \FireHub\Adapter\HTTP\Header\Name('X-Application'),
     *     new \FireHub\Adapter\HTTP\Header\Value('FireHub')
     * );
     *
     * $modified = $response->withHeaders($headers);
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Headers $headers <p>
     * Replacement response header collection.
     * </p>
     *
     * @return static Response with the specified headers.
     */
    final public function withHeaders (Headers $headers):static {

        return clone($this, [
            'headers' => $headers
        ]);

    }

    /**
     * ### Gets the HTTP response status
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Status HTTP response status.
     */
    public function status ():Status {

        return $this->status;

    }

    /**
     * ### Gets the HTTP response body
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Body HTTP response body.
     */
    public function body ():?Body {

        return $this->body;

    }

    /**
     * ### Gets the HTTP response headers
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Headers HTTP response headers.
     */
    public function headers ():Headers {

        return $this->headers;

    }

}