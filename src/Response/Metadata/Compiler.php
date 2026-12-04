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
 * ### HTTP response metadata compiler
 *
 * Compiles declarative HTTP response attributes into immutable response metadata.
 *
 * Attributes are processed in their supplied order.
 *
 * Non-repeatable metadata declarations replace previously declared values, while header operations preserve their
 * original declaration order.
 *
 * The compiler is independent of attribute discovery, route registration, and response execution.
 * @since 1.0.0
 */
final readonly class Compiler {

    /**
     * ### Compiles HTTP response attributes
     *
     * <code>
     * $compiler = new Compiler;
     *
     * $metadata = $compiler->compile(
     *     new Status(
     *         \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED
     *     ),
     *     new Cache(
     *         \FireHub\Adapter\HTTP\Header\Cache\Control::parse('no-store')
     *     )
     * );
     *
     * $metadata->cache()?->value(); // no-store
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\Status::status() To retrieve the declared response status.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\ContentType::contentType() To retrieve the content type.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\ContentDisposition::disposition() To retrieve the disposition.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\ContentLanguage::language() To retrieve the content language.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\Cache::control() To retrieve the cache control configuration.
     * @uses \FireHub\Adapter\HTTP\Response\Attribute\Produces::mediaTypes() To retrieve supported media types.
     *
     * @param \FireHub\Adapter\HTTP\Response\Attribute ...$attributes <p>
     * Declarative response attributes in processing order.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If an unsupported
     * response attribute is encountered.
     *
     * @return \FireHub\Adapter\HTTP\Response\Metadata Compiled response metadata.
     */
    public function compile (Attribute ...$attributes):Metadata {

        $status = null;
        $content_type = null;
        $content_disposition = null;
        $content_language = null;
        $cache = null;
        $produces = [];
        $header_operations = [];

        foreach ($attributes as $attribute)
            match (true) {
                $attribute instanceof Status => $status = $attribute->status(),
                $attribute instanceof ContentType => $content_type = $attribute->contentType(),
                $attribute instanceof ContentDisposition => $content_disposition = $attribute->disposition(),
                $attribute instanceof ContentLanguage => $content_language = $attribute->language(),
                $attribute instanceof Cache => $cache = $attribute->control(),
                $attribute instanceof Produces => $produces = $attribute->mediaTypes(),
                $attribute instanceof AddHeader, $attribute instanceof RemoveHeader, $attribute instanceof ReplaceHeader
                    => $header_operations[] = $attribute,
                default => throw new UnsupportedAttributeException(
                    context: [
                        'attribute' => $attribute::class
                    ]
                )
            };

        return new Metadata(
            status: $status,
            content_type: $content_type,
            content_disposition: $content_disposition,
            content_language: $content_language,
            cache: $cache,
            produces: $produces,
            header_operations: $header_operations
        );

    }

}