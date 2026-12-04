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

use FireHub\Adapter\HTTP\Negotiation\Metadata as NegotiationMetadata;

/**
 * ### HTTP response metadata
 *
 * Describes the declarative response configuration associated with an HTTP route.
 *
 * Contains the declared response status, content negotiation metadata, and ordered header operations.
 *
 * Response metadata is compiled during route registration and remains immutable throughout request execution.
 *
 * Content negotiation metadata describes available representation characteristics before response generation.
 *
 * Header operations describe modifications applied after response resolution.
 *
 * This object does not perform content negotiation, resolve response content, or modify HTTP responses.
 *
 * <code>
 * $metadata = new Metadata(
 *     status: Standard::OK,
 *     negotiation: new NegotiationMetadata(
 *         media_types: [Type::parse('application/json')]
 *     )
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
     * Declared response status, or null when no explicit status is declared.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $negotiation [optional] <p>
     * Declarative content negotiation metadata.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Response\Attribute\HeaderOperation> $header_operations [optional] <p>
     * Ordered response header operations.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private ?Status $status = null,
        private NegotiationMetadata $negotiation = new NegotiationMetadata,
        private array $header_operations = []
    ) {}

    /**
     * ### Creates empty response metadata
     *
     * <code>
     * $metadata = Metadata::empty();
     *
     * $metadata->isEmpty(); // true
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
     * ### Returns the declared response status
     *
     * <code>
     * $metadata = new Metadata(
     *     status: Standard::CREATED
     * );
     *
     * $metadata->status(); // Standard::CREATED
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Response\Status Declared response status, or null if not declared.
     */
    public function status ():?Status {

        return $this->status;

    }

    /**
     * ### Returns the content negotiation metadata
     *
     * <code>
     * $metadata = new Metadata(
     *     negotiation: new NegotiationMetadata(
     *         media_types: [Type::parse('application/json')]
     *     )
     * );
     *
     * $metadata->negotiation()->hasMediaTypes(); // true
     * $metadata->negotiation()->mediaTypes()[0]->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Metadata Declarative content negotiation metadata.
     */
    public function negotiation ():NegotiationMetadata {

        return $this->negotiation;

    }

    /**
     * ### Returns the declared response header operations
     *
     * Header operations are returned in their original declaration order.
     *
     * <code>
     * $metadata = new Metadata(
     *     header_operations: [
     *         new Cache(new Control(new PublicCache, new MaxAge(3600)))
     *     ]
     * );
     *
     * $metadata->headerOperations()[0]; // Cache attribute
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
     * ### Determines whether response metadata is empty
     *
     * Metadata is empty when no response status, content negotiation declarations, or header operations exist.
     *
     * <code>
     * $metadata = Metadata::empty();
     *
     * $metadata->isEmpty(); // true
     *
     * $metadata = new Metadata(
     *     status: Standard::OK
     * );
     *
     * $metadata->isEmpty(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::isEmpty() To determine negotiation metadata emptiness.
     *
     * @return bool True if no response declarations exist, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->status === null
            && $this->negotiation->isEmpty()
            && $this->header_operations === [];

    }

}