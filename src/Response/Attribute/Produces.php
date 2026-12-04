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

use FireHub\Adapter\HTTP\Header\Media\MediaType;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use FireHub\Runtime;
use Attribute;

/**
 * ### HTTP response produces an attribute
 *
 * Declares the media types that a controller class or action method is capable of producing.
 *
 * The declared media types represent the available response representations and may be used during content negotiation.
 *
 * The declaration order represents the server preference when multiple representations are equally acceptable.
 *
 * When declared at the controller class level, the media types represent the default supported representations for
 * its actions.
 *
 * An action method may override the controller-level declaration by defining its own produces attribute.
 *
 * This attribute does not perform content negotiation, serialization, or response body conversion.
 *
 * <code>
 * $attribute = new Produces(
 *     MediaType::parse('text/html'),
 *     MediaType::parse('application/json')
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Produces implements ResponseAttribute {

    /**
     * ### Supported response media types
     * @since 1.0.0
     *
     * @var non-empty-list<\FireHub\Adapter\HTTP\Header\Media\MediaType>
     */
    private array $media_types;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize the media type collection.
     *
     * @param \FireHub\Adapter\HTTP\Header\Media\MediaType $media_type <p>
     * Primary supported response media type.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Media\MediaType ...$media_types <p>
     * Additional supported response media types in server preference order.
     * </p>
     *
     * @return void
     */
    public function __construct (MediaType $media_type, MediaType ...$media_types) {

        $this->media_types = [
            $media_type,
            ...Runtime\Arr\Access::values($media_types)
        ];

    }

    /**
     * ### Returns the supported response media types
     *
     * <code>
     * $attribute = new Produces(
     *     MediaType::parse('text/html'),
     *     MediaType::parse('application/json')
     * );
     *
     * $attribute->mediaTypes();
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-list<\FireHub\Adapter\HTTP\Header\Media\MediaType> Supported response media types.
     */
    public function mediaTypes ():array {

        return $this->media_types;

    }

    /**
     * ### Returns the preferred response media type
     *
     * Returns the first declared media type, representing the primary server preference.
     *
     * <code>
     * $attribute = new Produces(
     *     MediaType::parse('text/html'),
     *     MediaType::parse('application/json')
     * );
     *
     * $attribute->preferred()->value(); // text/html
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Media\MediaType Preferred response media type.
     */
    public function preferred ():MediaType {

        return $this->media_types[0];

    }

}