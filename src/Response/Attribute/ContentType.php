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

namespace FireHub\Adapter\HTTP\Response\Attribute;

use FireHub\Adapter\HTTP\Header\Content\Type;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use Attribute;

/**
 * ### HTTP response content type attribute
 *
 * Declares the media type and optional media type parameters associated with an HTTP response.
 *
 * When declared at the controller class level, the content type represents the default content type for its actions.
 *
 * An action method may override the controller-level content type by declaring its own content type attribute.
 *
 * This attribute provides declarative response metadata without directly modifying an HTTP response, converting its
 * body, or performing content negotiation.
 *
 * <code>
 * $attribute = new ContentType(
 *     new Type(
 *         new \FireHub\Adapter\HTTP\Header\Media\MediaType(
 *             new \FireHub\Adapter\HTTP\Header\Media\Type('text'),
 *             new \FireHub\Adapter\HTTP\Header\Media\Subtype('html')
 *         )
 *     )
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class ContentType implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Type $content_type <p>
     * Declared HTTP response content type.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Type $content_type
    ) {}

    /**
     * ### Returns the declared HTTP response content type
     *
     * <code>
     * $attribute = new ContentType(
     *     Type::parse('text/html; charset=utf-8')
     * );
     *
     * $attribute->contentType()->value(); // text/html; charset=utf-8
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Type Declared HTTP response content type.
     */
    public function contentType ():Type {

        return $this->content_type;

    }

}