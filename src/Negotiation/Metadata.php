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

namespace FireHub\Adapter\HTTP\Negotiation;

/**
 * ### HTTP content negotiation metadata
 *
 * Describes the declarative representation availability associated with an HTTP route.
 *
 * Contains the media types, languages, and content codings declared by the server.
 *
 * Each negotiation dimension preserves its original declaration order, allowing the server to express its
 * preferences when multiple representations are equally acceptable to the client.
 *
 * Empty collections indicate the absence of an explicit declaration for the corresponding negotiation dimension.
 *
 * This metadata does not resolve default values, determine encoder availability, or perform content negotiation.
 *
 * <code>
 * $metadata = new Metadata(
 *     media_types: [
 *         Type::parse('text/html; charset=utf-8'),
 *         Type::parse('application/json')
 *     ],
 *     languages: [
 *         new Tag('en-US'),
 *         new Tag('hr-HR')
 *     ],
 *     encodings: [
 *         Encoding::parse('gzip'),
 *         Encoding::parse('identity')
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
     * @param list<\FireHub\Adapter\HTTP\Header\Content\Type> $media_types [optional] <p>
     * Declared media types and their associated parameters in descending order of server preference.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Language\Tag> $languages [optional] <p>
     * Declared languages in descending order of server preference.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $encodings [optional] <p>
     * Declared content codings in descending order of server preference.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private array $media_types = [],
        private array $languages = [],
        private array $encodings = []
    ) {}

    /**
     * ### Creates empty content negotiation metadata
     *
     * <code>
     * $metadata = Metadata::empty();
     *
     * $metadata->isEmpty(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Empty content negotiation metadata.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Returns the declared response media types
     *
     * Media types include their associated parameters and preserve their original declaration order.
     *
     * <code>
     * $metadata = new Metadata(
     *     media_types: [
     *         Type::parse('text/html; charset=utf-8'),
     *         Type::parse('application/json')
     *     ]
     * );
     *
     * $metadata->mediaTypes()[0]->value(); // text/html; charset=utf-8
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Content\Type> Declared response media types.
     */
    public function mediaTypes ():array {

        return $this->media_types;

    }

    /**
     * ### Returns the declared response languages
     *
     * Languages preserve their original declaration order.
     *
     * <code>
     * $metadata = new Metadata(
     *     languages: [
     *         new Tag('en-US'),
     *         new Tag('hr-HR')
     *     ]
     * );
     *
     * $metadata->languages()[0]->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Language\Tag> Declared response languages.
     */
    public function languages ():array {

        return $this->languages;

    }

    /**
     * ### Returns the declared response content codings
     *
     * Content codings preserve their original declaration order.
     *
     * <code>
     * $metadata = new Metadata(
     *     encodings: [
     *         Encoding::parse('gzip'),
     *         Encoding::parse('identity')
     *     ]
     * );
     *
     * $metadata->encodings()[0]->value(); // gzip
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Declared response content codings.
     */
    public function encodings ():array {

        return $this->encodings;

    }

    /**
     * ### Determines whether response media types are explicitly declared
     *
     * <code>
     * $metadata = new Metadata(
     *     media_types: [Type::parse('application/json')]
     * );
     *
     * $metadata->hasMediaTypes(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if response media types are declared, false otherwise.
     */
    public function hasMediaTypes ():bool {

        return $this->media_types !== [];

    }

    /**
     * ### Determines whether response languages are explicitly declared
     *
     * <code>
     * $metadata = new Metadata(
     *     languages: [new Tag('en-US')]
     * );
     *
     * $metadata->hasLanguages(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if response languages are declared, false otherwise.
     */
    public function hasLanguages ():bool {

        return $this->languages !== [];

    }

    /**
     * ### Determines whether response content codings are explicitly declared
     *
     * <code>
     * $metadata = new Metadata(
     *     encodings: [Encoding::parse('gzip')]
     * );
     *
     * $metadata->hasEncodings(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if response content codings are declared, false otherwise.
     */
    public function hasEncodings ():bool {

        return $this->encodings !== [];

    }

    /**
     * ### Determines whether content negotiation metadata is empty
     *
     * Metadata is empty when no negotiation dimension contains an explicit server declaration.
     *
     * <code>
     * $metadata = Metadata::empty();
     *
     * $metadata->isEmpty(); // true
     *
     * $metadata = new Metadata(
     *     languages: [new Tag('en-US')]
     * );
     *
     * $metadata->isEmpty(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if no negotiation declarations are available, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->media_types === []
            && $this->languages === []
            && $this->encodings === [];

    }

}