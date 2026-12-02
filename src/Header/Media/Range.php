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

use FireHub\Core\Meta\Enum\Media\ {
    MediaType as KnownMediaType, Type as KnownType
};
use FireHub\Core\Type\Media\ {
    MediaType as MediaTypeContract,
    Type as TypeContract,
    Subtype as SubtypeContract
};
use FireHub\Foundation\Media\ {
    Type, Subtype
};
use FireHub\Adapter\HTTP\Header\Value;
use FireHub\Foundation\Media\Exception\ {
    InvalidTypeException, InvalidSubtypeException
};
use FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException;
use FireHub\Runtime;

/**
 * ### HTTP media range
 *
 * Represents a media range used in HTTP content negotiation.
 *
 * A media range identifies one or more acceptable Internet media types. Supports exact media types, primary type
 * wildcards, and global wildcards.
 *
 * Media ranges are case-insensitive. The original casing is preserved for serialization, while comparisons use
 * normalized lowercase values.
 *
 * Media parameters and quality preferences are managed separately.
 *
 * <code>
 * $range = new Range(
 *     new Type('application'),
 *     new Subtype('json')
 * );
 *
 * $range->value(); // application/json
 *
 * $range = new Range(new Type('application'));
 *
 * $range->value(); // application/*
 * </code>
 *
 * @since 1.0.0
 *
 * @link https://www.rfc-editor.org/rfc/rfc9110#section-12.5.1
 */
final readonly class Range extends Value {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\ValueObject::guard() To validate the media range structure.
     * @uses self::value() To serialize the media range.
     *
     * @param null|\FireHub\Core\Type\Media\Type $type [optional] <p>
     * Primary media type, or null to match all primary media types.
     * </p>
     * @param null|\FireHub\Core\Type\Media\Subtype $subtype [optional] <p>
     * Media subtype, or null to match all subtypes.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the media range or HTTP header
     * field value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function __construct (
        private ?TypeContract $type = null,
        private ?SubtypeContract $subtype = null
    ) {

        $this->guard(
            fn():bool => $this->type !== null || $this->subtype === null,
            fn():InvalidFieldValueException => new InvalidFieldValueException(
                'A media range cannot specify a subtype without a primary type.'
            )
        );

        parent::__construct($this->value());

    }

    /**
     * ### Creates a global wildcard media range
     *
     * Creates a media range matching all Internet media types.
     *
     * <code>
     * $range = Range::any();
     *
     * $range->isAny(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Global wildcard media range.
     */
    public static function any ():self {

        return new self;

    }

    /**
     * ### Creates an exact media range
     *
     * Creates a media range from an existing Internet media type.
     *
     * <code>
     * $media = FoundationMediaType::parse('application/json');
     *
     * $range = Range::exact($media);
     *
     * $range->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\Media\MediaType::type() To retrieve the primary media type.
     * @uses \FireHub\Core\Type\Media\MediaType::subtype() To retrieve the media subtype.
     *
     * @param \FireHub\Core\Type\Media\MediaType $media <p>
     * Internet media type.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the media range or HTTP header
     * field value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Exact media range.
     */
    public static function exact (MediaTypeContract $media):self {

        return new self(
            $media->type(),
            $media->subtype()
        );

    }

    /**
     * ### Creates a range from a known media type
     *
     * <code>
     * $range = Range::known(KnownMediaType::APPLICATION_JSON);
     *
     * $range->value(); // application/json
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
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the media range or HTTP header
     * field value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Exact media range.
     */
    public static function known (KnownMediaType $media_type):self {

        return self::parse($media_type->value);

    }

    /**
     * ### Creates a range for a known primary media type
     *
     * Creates a media range matching all subtypes of the specified primary media type.
     *
     * <code>
     * $range = Range::knownType(KnownType::IMAGE);
     *
     * $range->value(); // image/*
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\Media\Type::known()
     * To create the primary media type.
     *
     * @param \FireHub\Core\Meta\Enum\Media\Type $type <p>
     * Predefined primary media type.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the media range or HTTP header
     * field value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Primary type wildcard media range.
     */
    public static function knownType (KnownType $type):self {

        return new self(Type::known($type));

    }

    /**
     * ### Parses a serialized media range
     *
     * <code>
     * Range::parse('application/json');
     * Range::parse('application/*');
     * Range::parse('*'.'/*');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To separate the media range components.
     * @uses \FireHub\Runtime\Arr\Inspection::count() To validate the number of components.
     *
     * @param string $value <p>
     * Serialized HTTP media range.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the media range or HTTP header
     * field value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Parsed media range.
     */
    public static function parse (string $value):self {

        if ($value === '*/*')
            return self::any();

        $parts = Runtime\Str\SB\Delimiter::explode($value, '/', 2);

        if (Runtime\Arr\Inspection::count($parts) !== 2)
            throw new InvalidFieldValueException(
                'Invalid HTTP media range.'
            );

        /** @var array{non-empty-string, non-empty-string} $parts */
        [$type, $subtype] = $parts;

        if ($type === '' || $subtype === '')
            throw new InvalidFieldValueException(
                'Invalid HTTP media range.'
            );

        if ($type === '*')
            throw new InvalidFieldValueException(
                'A wildcard primary type requires a wildcard subtype.'
            );

        try {

            return new self(
                new Type($type),
                $subtype === '*' ? null : new Subtype($subtype)
            );

        } catch (InvalidTypeException|InvalidSubtypeException $exception) {

            throw new InvalidFieldValueException(
                'Invalid HTTP media range.',
                previous: $exception
            );

        }

    }

    /**
     * ### Checks whether an Internet media type matches this range
     *
     * Compares media type components independently of their concrete value object implementations.
     *
     * <code>
     * $range = Range::parse('image/*');
     *
     * $range->matches(
     *     FoundationMediaType::parse('image/png')
     * ); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the media type components.
     *
     * @param \FireHub\Core\Type\Media\MediaType $media <p>
     * Internet media type to match against this range.
     * </p>
     *
     * @return bool True if the media type matches this range, false otherwise.
     */
    public function matches (MediaTypeContract $media):bool {

        if ($this->type === null)
            return true;

        if (
            Runtime\Str\SB\Casing::toLower($this->type->value())
            !== Runtime\Str\SB\Casing::toLower($media->type()->value())
        )
            return false;

        return $this->subtype === null
            || Runtime\Str\SB\Casing::toLower($this->subtype->value())
            === Runtime\Str\SB\Casing::toLower($media->subtype()->value());

    }

    /**
     * ### Checks whether this range matches all media types
     *
     * <code>
     * Range::any()->isAny();              // true
     * Range::parse('image/*')->isAny();   // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if this is a global wildcard media range, false otherwise.
     */
    public function isAny ():bool {

        return $this->type === null;

    }

    /**
     * ### Checks whether this range contains a wildcard
     *
     * <code>
     * Range::any()->isWildcard();                     // true
     * Range::parse('image/*')->isWildcard();          // true
     * Range::parse('image/png')->isWildcard();        // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if the media range contains a wildcard, false otherwise.
     */
    public function isWildcard ():bool {

        return $this->subtype === null;

    }

    /**
     * ### Checks whether this range represents an exact media type
     *
     * <code>
     * Range::parse('application/json')->isExact(); // true
     * Range::parse('application/*')->isExact();    // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if this is an exact media range, false otherwise.
     */
    public function isExact ():bool {

        return $this->subtype !== null;

    }

    /**
     * ### Returns the media range specificity
     *
     * Returns the structural specificity of the media range:
     *
     * - 0: Global wildcard.
     * - 1: Primary type wildcard.
     * - 2: Exact media type.
     *
     * Media parameters and quality preferences are not considered.
     *
     * <code>
     * Range::any()->specificity();                     // 0
     * Range::parse('image/*')->specificity();          // 1
     * Range::parse('image/png')->specificity();        // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @return int<0, 2> Structural media range specificity.
     */
    public function specificity ():int {

        return match (true) {
            $this->type === null => 0,
            $this->subtype === null => 1,
            default => 2
        };

    }

    /**
     * ### Returns the primary media type
     *
     * <code>
     * Range::parse('image/*')->type()?->value(); // image
     * Range::any()->type();                     // null
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Core\Type\Media\Type Primary media type, or null if all primary media types are matched.
     */
    public function type ():?TypeContract {

        return $this->type;

    }

    /**
     * ### Returns the media subtype
     *
     * <code>
     * Range::parse('image/png')->subtype()?->value(); // png
     * Range::parse('image/*')->subtype();             // null
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Core\Type\Media\Subtype Media subtype, or null if all subtypes are matched.
     */
    public function subtype ():?SubtypeContract {

        return $this->subtype;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * Range::parse('image/png')->value(); // image/png
     * Range::parse('image/*')->value();   // image/*
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\Media\Type::value() To serialize the primary media type.
     * @uses \FireHub\Core\Type\Media\Subtype::value() To serialize the media subtype.
     *
     * @return non-empty-string Serialized HTTP media range.
     */
    public function value ():string {

        return ($this->type?->value() ?? '*')
            .'/'
            .($this->subtype?->value() ?? '*');

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the media range.
     *
     * @return string Normalized HTTP media range.
     */
    protected function comparisonValue ():string {

        return Runtime\Str\SB\Casing::toLower($this->value());

    }

}