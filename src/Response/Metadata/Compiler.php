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

namespace FireHub\Adapter\HTTP\Response\Metadata;

use FireHub\Adapter\HTTP\Response\Attribute;
use FireHub\Adapter\HTTP\Response\Attribute\ {
    AddHeader, Cache, ContentDisposition, ContentLanguage, ContentType, Produces, RemoveHeader, ReplaceHeader, Status
};
use FireHub\Adapter\HTTP\Response\Metadata;
use FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException;

/**
 * ### Compiles declarative HTTP response metadata
 *
 * Converts response attributes into immutable response metadata suitable for subsequent response processing and
 * content negotiation.
 *
 * Status and representation declarations replace previously configured values, while header operations preserve
 * their original compilation order.
 *
 * Attributes are processed in the order in which they are provided, allowing higher-priority declarations to
 * override previously configured values.
 *
 * The compiler does not discover attributes through reflection, modify HTTP responses, execute header operations, or
 * perform content negotiation.
 *
 * <code>
 * $compiler = new Compiler;
 *
 * $metadata = $compiler->compile(
 *     new Status(Standard::CREATED),
 *     new Cache(new Control(new NoStore)),
 *     new Produces(MediaType::parse('application/json'))
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Compiler {

    /**
     * ### Compiles response attributes into immutable metadata
     *
     * Later status and representation declarations replace earlier declarations.
     *
     * Specialized and generic header operations are collected in their original order without being executed or
     * consolidated.
     *
     * When no attributes are provided, empty response metadata is returned.
     *
     * <code>
     * $metadata = $compiler->compile(
     *     new Status(Standard::OK),
     *     new Cache(new Control(new NoStore)),
     *     new Status(Standard::CREATED),
     *     new RemoveHeader(new Name('Cache-Control'))
     * );
     *
     * $metadata->status(); // Standard::CREATED
     * $metadata->headerOperations(); // Cache, RemoveHeader
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Attribute ...$attributes <p>
     * Response attributes in their intended compilation order.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If an unsupported
     * response attribute is encountered.
     *
     * @return \FireHub\Adapter\HTTP\Response\Metadata Compiled response metadata.
     */
    public function compile (Attribute ...$attributes):Metadata {

        $status = null;
        $produces = [];
        $header_operations = [];

        foreach ($attributes as $attribute)
            match (true) {
                $attribute instanceof Status
                    => $status = $attribute->status(),
                $attribute instanceof Produces
                    => $produces = $attribute->mediaTypes(),
                $attribute instanceof AddHeader, $attribute instanceof Cache, $attribute instanceof ContentDisposition,
                $attribute instanceof ContentLanguage, $attribute instanceof ContentType,
                $attribute instanceof RemoveHeader,$attribute instanceof ReplaceHeader
                    => $header_operations[] = $attribute,
                default => throw new UnsupportedAttributeException(
                    context: [
                        'attribute' => $attribute::class
                    ]
                )
            };

        return new Metadata(
            status: $status,
            produces: $produces,
            header_operations: $header_operations
        );

    }

}