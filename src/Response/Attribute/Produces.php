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
use FireHub\Runtime;
use Attribute;

/**
 * ### HTTP response media type production attribute
 *
 * Declares the media types and their associated parameters that a controller or action can produce.
 *
 * Available media types are evaluated during HTTP content negotiation according to the client preferences declared
 * in the Accept header.
 *
 * Media types preserve their original declaration order, allowing the server to express its preferences when
 * multiple media types are equally acceptable to the client.
 *
 * This attribute does not directly modify the response Content-Type header or generate response content.
 *
 * <code>
 * $attribute = new Produces(
 *     Type::parse('text/html; charset=utf-8'),
 *     Type::parse('application/json')
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Produces implements ResponseAttribute {

    /**
     * ### Available response media types
     * @since 1.0.0
     *
     * @var non-empty-list<\FireHub\Adapter\HTTP\Header\Content\Type>
     */
    private array $media_types;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize available media type indexes.
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Type $media_type <p>
     * Preferred server media type and its associated parameters.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Content\Type ...$media_types <p>
     * Additional available media types in descending order of server preference.
     * </p>
     *
     * @return void
     */
    public function __construct (Type $media_type, Type ...$media_types) {

        $this->media_types = [$media_type, ...Runtime\Arr\Access::values($media_types)];

    }

    /**
     * ### Returns the available response media types
     *
     * Media types include their associated parameters and are returned in their original declaration order.
     *
     * <code>
     * $attribute = new Produces(
     *     Type::parse('text/html; charset=utf-8'),
     *     Type::parse('application/json')
     * );
     *
     * $attribute->mediaTypes()[0]->value(); // text/html; charset=utf-8
     * $attribute->mediaTypes()[1]->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-list<\FireHub\Adapter\HTTP\Header\Content\Type> Available response media types.
     */
    public function mediaTypes ():array {

        return $this->media_types;

    }

    /**
     * ### Returns the preferred server media type
     *
     * Returns the first declared media type and its associated parameters without evaluating client preferences.
     *
     * <code>
     * $attribute = new Produces(
     *     Type::parse('text/html; charset=utf-8'),
     *     Type::parse('application/json')
     * );
     *
     * $attribute->preferred()->value(); // text/html; charset=utf-8
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Type Preferred server media type.
     */
    public function preferred ():Type {

        return $this->media_types[0];

    }

}