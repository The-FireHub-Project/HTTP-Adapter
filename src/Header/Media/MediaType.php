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

namespace FireHub\Adapter\HTTP\Header\Media;

use FireHub\Core\Type\Media\ {
    MediaType as MediaTypeContract, Type, Subtype
};
use FireHub\Core\Meta\Enum\Media\MediaType as KnownMediaType;
use FireHub\Foundation\Media\MediaType as FoundationMediaType;
use FireHub\Adapter\HTTP\Header\Value;
use FireHub\Foundation\Media\Exception\ {
    InvalidMediaTypeException, InvalidTypeException, InvalidSubtypeException
};
use FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException;
use FireHub\Runtime;

/**
 * ### HTTP media type
 *
 * Represents an Internet media type as an HTTP header field value.
 *
 * Delegates media type representation, parsing, and validation to the shared media type implementation.
 *
 * Media type parameters and wildcard media ranges are managed separately.
 *
 * The original casing is preserved for serialization, while comparisons use normalized lowercase values.
 *
 * <code>
 * $header = new MediaType(
 *     FoundationMediaType::parse('application/json')
 * );
 *
 * $header->value(); // application/json
 * </code>
 *
 * @since 1.0.0
 */
final readonly class MediaType extends Value {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\Media\MediaType::value() To retrieve the serialized media type.
     *
     * @param \FireHub\Core\Type\Media\MediaType $media_type <p>
     * Internet media type represented by the HTTP header value.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function __construct (
        private MediaTypeContract $media_type
    ) {

        parent::__construct($media_type->value());

    }

    /**
     * ### Parses a serialized HTTP media type
     *
     * <code>
     * $header = MediaType::parse('application/json');
     *
     * $header->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\Media\MediaType::parse() To parse the Internet media type.
     *
     * @param string $value <p>
     * Serialized Internet media type.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Parsed HTTP media type.
     */
    public static function parse (string $value):self {

        try {

            return new self(
                FoundationMediaType::parse($value)
            );

        } catch (InvalidMediaTypeException|InvalidTypeException|InvalidSubtypeException $exception) {

            throw new InvalidFieldValueException(
                'Invalid HTTP media type.',
                previous: $exception
            );

        }

    }

    /**
     * ### Creates an HTTP media type from a known media type
     *
     * <code>
     * $header = MediaType::known(KnownMediaType::APPLICATION_JSON);
     *
     * $header->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::parse() To parse the predefined media type.
     *
     * @param \FireHub\Core\Meta\Enum\Media\MediaType $media_type <p>
     * Predefined Internet media type.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self HTTP media type.
     */
    public static function known (KnownMediaType $media_type):self {

        return self::parse($media_type->value);

    }

    /**
     * ### Returns the underlying Internet media type
     *
     * <code>
     * $header = MediaType::parse('application/json');
     *
     * $header->mediaType()->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Core\Type\Media\MediaType Underlying Internet media type.
     */
    public function mediaType ():MediaTypeContract {

        return $this->media_type;

    }

    /**
     * ### Returns the primary media type
     *
     * <code>
     * $header = MediaType::parse('application/json');
     *
     * $header->type()->value(); // application
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\Media\MediaType::type() To retrieve the primary media type.
     *
     * @return \FireHub\Core\Type\Media\Type Primary media type.
     */
    public function type ():Type {

        return $this->media_type->type();

    }

    /**
     * ### Returns the media subtype
     *
     * <code>
     * $header = MediaType::parse('application/json');
     *
     * $header->subtype()->value(); // json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\Media\MediaType::subtype() To retrieve the media subtype.
     *
     * @return \FireHub\Core\Type\Media\Subtype Media subtype.
     */
    public function subtype ():Subtype {

        return $this->media_type->subtype();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Value::value() To retrieve the serialized HTTP header value.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the media type.
     */
    protected function comparisonValue ():string {

        return Runtime\Str\SB\Casing::toLower($this->value());

    }

}