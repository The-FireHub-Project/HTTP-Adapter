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

namespace FireHub\Adapter\HTTP\Response;

/**
 * ### Immutable HTTP response metadata
 *
 * Represents compiled declarative response configuration associated with an HTTP route.
 *
 * Contains an optional response status, supported response media types, and an ordered collection of response header
 * operations.
 *
 * Header operations preserve their compilation order, allowing specialized and generic header attributes to
 * participate in the same precedence rules.
 *
 * Supported media types are preserved in server preference order for subsequent content negotiation.
 *
 * Response metadata does not modify HTTP responses, perform content negotiation, or execute header operations.
 *
 * <code>
 * $metadata = new Metadata(
 *     status: Standard::CREATED,
 *     produces: [
 *         MediaType::parse('application/json')
 *     ],
 *     header_operations: [
 *         new Cache(new Control(new NoStore))
 *     ]
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Metadata {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param null|\FireHub\Adapter\HTTP\Response\Status $status [optional] <p>
     * Configured response status, or null when no status is specified.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Media\MediaType> $produces [optional] <p>
     * Supported response media types in server preference order.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Response\Attribute\HeaderOperation> $header_operations [optional] <p>
     * Response header operations in their intended execution order.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private ?Status $status = null,
        private array $produces = [],
        private array $header_operations = []
    ) {}

    /**
     * ### Creates empty response metadata
     *
     * <code>
     * $metadata = Metadata::empty();
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Empty response metadata.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Returns the configured response status
     *
     * <code>
     * $status = $metadata->status();
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Response\Status Configured response status, or null if unspecified.
     */
    public function status ():?Status {

        return $this->status;

    }

    /**
     * ### Returns supported response media types
     *
     * Media types are returned in server preference order.
     *
     * An empty list indicates that no explicit response media type restrictions have been declared.
     *
     * <code>
     * foreach ($metadata->produces() as $media_type)
     *     echo $media_type->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Media\MediaType> Supported response media types.
     */
    public function produces ():array {

        return $this->produces;

    }

    /**
     * ### Returns ordered response header operations
     *
     * Specialized and generic header operations are returned in their intended execution order.
     *
     * <code>
     * foreach ($metadata->headerOperations() as $operation) {
     *     // Process the header operation.
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Response\Attribute\HeaderOperation> Ordered response header operations.
     */
    public function headerOperations ():array {

        return $this->header_operations;

    }

    /**
     * ### Checks whether response metadata is empty
     *
     * <code>
     * if ($metadata->isEmpty()) {
     *     // No declarative response configuration is available.
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if no response metadata is configured.
     */
    public function isEmpty ():bool {

        return $this->status === null
            && $this->produces === []
            && $this->header_operations === [];

    }

}