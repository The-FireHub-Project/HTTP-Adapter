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

use FireHub\Adapter\HTTP\Negotiation\Metadata as NegotiationMetadata;
use FireHub\Adapter\HTTP\Response\ {
    Attribute, Metadata
};
use FireHub\Adapter\HTTP\Response\Attribute\ {
    AddHeader, Cache, ContentDisposition, ContentLanguage, ContentType, Produces, ProducesEncoding, ProducesLanguage,
    RemoveHeader, ReplaceHeader, Status
};
use FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException;

/**
 * ### HTTP response metadata compiler
 *
 * Compiles declarative response attributes into immutable HTTP response metadata.
 *
 * Response status and content negotiation declarations follow a last-declaration-wins strategy.
 *
 * Each content negotiation dimension is compiled independently, allowing individual declarations
 * to override previously declared values without affecting other negotiation dimensions.
 *
 * Response header operations preserve their original declaration order.
 *
 * Attributes must be provided in the ascending order of the declaration precedence.
 *
 * <code>
 * $metadata = (new Compiler)->compile(
 *     new Status(Standard::OK),
 *     new Produces(Type::parse('application/json')),
 *     new ProducesLanguage(new Tag('en-US')),
 *     new ProducesEncoding(Encoding::parse('identity'))
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Compiler {

    /**
     * ### Compiles response attributes into response metadata
     *
     * Later status declarations replace previously declared response statuses.
     *
     * Later content negotiation declarations replace previously declared values within the same negotiation dimension.
     *
     * Header operations are collected in their original declaration order.
     *
     * <code>
     * $compiler = new Compiler;
     *
     * $metadata = $compiler->compile(
     *     new Status(Standard::OK),
     *     new Produces(
     *         Type::parse('text/html'),
     *         Type::parse('application/json')
     *     ),
     *     new ProducesLanguage(
     *         new Tag('en-US'),
     *         new Tag('hr-HR')
     *     ),
     *     new ProducesEncoding(
     *         Encoding::parse('gzip'),
     *         Encoding::parse('identity')
     *     ),
     *     new Cache(new Control(new PublicCache, new MaxAge(3600)))
     * );
     *
     * $metadata->negotiation()->hasMediaTypes(); // true
     * $metadata->negotiation()->hasLanguages(); // true
     * $metadata->negotiation()->hasEncodings(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\Status::status() To retrieve the declared response status.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\Produces::mediaTypes() To retrieve declared media types.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\ProducesLanguage::languages() To retrieve declared languages.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\ProducesEncoding::encodings() To retrieve declared codings.
     *
     * @param \FireHub\Adapter\HTTP\Response\Attribute ...$attributes <p>
     * Response attributes in ascending order of declaration precedence.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If an unsupported
     * response attribute is encountered.
     *
     * @return \FireHub\Adapter\HTTP\Response\Metadata Compiled response metadata.
     */
    public function compile (Attribute ...$attributes):Metadata {

        $status = null;
        $media_types = [];
        $languages = [];
        $encodings = [];
        $header_operations = [];

        foreach ($attributes as $attribute) {

            match (true) {
                $attribute instanceof Status => $status = $attribute->status(),
                $attribute instanceof Produces => $media_types = $attribute->mediaTypes(),
                $attribute instanceof ProducesLanguage => $languages = $attribute->languages(),
                $attribute instanceof ProducesEncoding => $encodings = $attribute->encodings(),
                $attribute instanceof AddHeader, $attribute instanceof Cache, $attribute instanceof ContentDisposition,
                $attribute instanceof ContentLanguage, $attribute instanceof ContentType,
                $attribute instanceof RemoveHeader, $attribute instanceof ReplaceHeader
                    => $header_operations[] = $attribute,
                default => throw new UnsupportedAttributeException(
                    context: ['attribute' => $attribute::class]
                )
            };

        }

        return new Metadata(
            status: $status,
            negotiation: new NegotiationMetadata(
                media_types: $media_types,
                languages: $languages,
                encodings: $encodings
            ),
            header_operations: $header_operations
        );

    }

}