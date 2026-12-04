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

use FireHub\Adapter\HTTP\Header\ {
    Coding\Content\Value as Encoding, Content\Type, Language\Tag
};
use FireHub\Runtime;

/**
 * ### Available HTTP representation
 *
 * Describes an individual representation available on the server for HTTP content negotiation.
 *
 * A representation consists of a media type with optional parameters, an optional language tag, and a content coding.
 *
 * Identity coding represents a representation without an applied content coding transformation.
 *
 * A representation without a declared language does not express a language-specific characteristic.
 *
 * This object describes representation characteristics without containing or generating the actual representation
 * content.
 *
 * <code>
 * $representation = new Representation(
 *     Type::parse('text/html; charset=utf-8'),
 *     new Tag('en-US'),
 *     Encoding::parse('gzip')
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Representation {

    /**
     * ### Representation content coding
     * @since 1.0.0
     */
    private Encoding $encoding;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::parse() To create the default identity coding.
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Type $media_type <p>
     * Representation media type and its associated parameters.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Language\Tag $language [optional] <p>
     * Representation language, or null when no language characteristic is declared.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding [optional] <p>
     * Representation content coding, or null to use identity coding.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Type $media_type,
        private ?Tag $language = null,
        ?Encoding $encoding = null
    ) {

        $this->encoding = $encoding ?? Encoding::parse('identity');

    }

    /**
     * ### Returns the representation media type
     *
     * Includes all parameters associated with the representation media type.
     *
     * <code>
     * $representation = new Representation(
     *     Type::parse('text/html; charset=utf-8')
     * );
     *
     * $representation->mediaType()->value(); // text/html; charset=utf-8
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Type Representation media type.
     */
    public function mediaType ():Type {

        return $this->media_type;

    }

    /**
     * ### Returns the representation language
     *
     * <code>
     * $representation = new Representation(
     *     Type::parse('text/html'),
     *     new Tag('en-US')
     * );
     *
     * $representation->language()?->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Language\Tag Representation language, or null if not declared.
     */
    public function language ():?Tag {

        return $this->language;

    }

    /**
     * ### Returns the representation content coding
     *
     * <code>
     * $representation = new Representation(
     *     Type::parse('application/json')
     * );
     *
     * $representation->encoding()->value(); // identity
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Coding\Content\Value Representation content coding.
     */
    public function encoding ():Encoding {

        return $this->encoding;

    }

    /**
     * ### Determines whether the representation uses identity coding
     *
     * Identity coding represents the absence of a content-coding transformation.
     *
     * <code>
     * $representation = new Representation(
     *     Type::parse('application/json')
     * );
     *
     * $representation->isIdentity(); // true
     *
     * $representation = new Representation(
     *     Type::parse('application/json'),
     *     encoding: Encoding::parse('gzip')
     * );
     *
     * $representation->isIdentity(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the content coding value.
     *
     * @return bool True if the representation uses identity coding, false otherwise.
     */
    public function isIdentity ():bool {

        return Runtime\Str\SB\Casing::toLower($this->encoding->value()) === 'identity';

    }

}