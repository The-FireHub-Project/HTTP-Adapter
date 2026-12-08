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

namespace FireHub\Adapter\HTTP\Header;

use FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException;
use FireHub\Core\Type\ValueObject;
use FireHub\Runtime;

/**
 * ### Represents the HTTP Vary header
 *
 * Identifies the request header fields that may influence the selection of an HTTP response representation.
 *
 * Field names are compared case-insensitively while preserving their original declaration order and casing.
 *
 * Duplicate field names are removed during construction.
 *
 * A wildcard indicates that representation selection cannot be determined solely from request header fields.
 *
 * When a wildcard is present, all other field names are discarded.
 *
 * This value object does not determine cacheability or perform HTTP content negotiation.
 *
 * <code>
 * $vary = new Vary(
 *     new Name('Accept'),
 *     new Name('Accept-Language'),
 *     new Name('Accept-Encoding')
 * );
 *
 * $vary->value(); // Accept, Accept-Language, Accept-Encoding
 * </code>
 *
 * @since 1.0.0
 *
 * @extends \FireHub\Core\Type\ValueObject<string>
 */
final readonly class Vary extends ValueObject {

    /**
     * ### Request header field names
     * @since 1.0.0
     *
     * @var list<\FireHub\Adapter\HTTP\Header\Name>
     */
    private array $names;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Name::value() To retrieve the field name.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize field names.
     *
     * @param \FireHub\Adapter\HTTP\Header\Name ...$names <p>
     * Request header fields that may influence representation selection.
     * </p>
     *
     * @return void
     */
    public function __construct (Name ...$names) {

        $unique = []; $seen = [];
        foreach ($names as $name) {

            $value = $name->value();

            if ($value === '*') {

                $this->names = [$name];

                return;

            }

            $key = Runtime\Str\SB\Casing::toLower($value);

            if (isset($seen[$key]))
                continue;

            $seen[$key] = true;
            $unique[] = $name;

        }

        $this->names = $unique;

    }

    /**
     * ### Parses an HTTP Vary header
     *
     * Converts a comma-separated list of request header field names into a Vary header.
     *
     * Empty field names within a non-empty list are rejected.
     *
     * <code>
     * $vary = Vary::parse('Accept, Accept-Encoding, accept');
     *
     * $vary->value(); // Accept, Accept-Encoding
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To split field names.
     * @uses \FireHub\Runtime\Str\SB\Transform::trim() To remove optional whitespace.
     *
     * @param string $value <p>
     * Serialized HTTP Vary header value.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If a field name is empty.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldNameException If a field name is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Parsed Vary header.
     */
    public static function parse (string $value):self {

        if (Runtime\Str\SB\Transform::trim($value, characters: " \t") === '')
            return new self;

        $names = [];

        foreach (Runtime\Str\SB\Delimiter::explode($value, ',') as $name) {

            $name = Runtime\Str\SB\Transform::trim($name, characters: " \t");

            if ($name === '')
                throw new InvalidFieldValueException(
                    'The Vary header contains an empty field name.'
                );

            $names[] = new Name($name);

        }

        return new self(...$names);

    }

    /**
     * ### Creates a wildcard Vary header
     *
     * Indicates that representation selection cannot be determined solely from request header fields.
     *
     * <code>
     * Vary::wildcard()->value(); // *
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Wildcard Vary header.
     */
    public static function wildcard ():self {

        return new self(new Name('*'));

    }

    /**
     * ### Determines whether the 'Vary' header is empty
     * @since 1.0.0
     *
     * @return bool True if no field names are stored, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->names === [];

    }

    /**
     * ### Determines whether the 'Vary' header contains a wildcard
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Name::value() To retrieve the field name.
     *
     * @return bool True if the Vary header contains a wildcard, false otherwise.
     */
    public function isWildcard ():bool {

        return isset($this->names[0])
            && $this->names[0]->value() === '*';

    }

    /**
     * ### Determines whether a request header field name is explicitly stored
     *
     * Field names are compared case-insensitive.
     *
     * A wildcard does not represent an explicit declaration of every possible field name.
     *
     * <code>
     * $vary = Vary::parse('Accept, Accept-Encoding');
     *
     * $vary->contains(new Name('accept')); // true
     * $vary->contains(new Name('Origin')); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Name::equalsIgnoreCase() To compare field names.
     *
     * @param \FireHub\Adapter\HTTP\Header\Name $name <p>
     * Request header field name to search for.
     * </p>
     *
     * @return bool True if the field name is explicitly stored, false otherwise.
     */
    public function contains (Name $name):bool {

        foreach ($this->names as $stored)
            if ($stored->equalsIgnoreCase($name))
                return true;

        return false;

    }

    /**
     * ### Adds request header field names
     *
     * Existing field names are preserved and duplicate names are removed.
     *
     * A wildcard takes precedence over all other field names.
     *
     * <code>
     * $vary = Vary::parse('Accept');
     *
     * $updated = $vary->add(
     *     new Name('Accept-Encoding'),
     *     new Name('accept')
     * );
     *
     * $updated->value(); // Accept, Accept-Encoding
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Name ...$names <p>
     * Request header field names to add.
     * </p>
     *
     * @return self Updated Vary header.
     */
    public function add (Name ...$names):self {

        return new self(
            ...$this->names,
            ...$names
        );

    }

    /**
     * ### Merges another Vary header
     *
     * Combines both field name collections while removing duplicate names.
     *
     * A wildcard in either collection takes precedence over all other field names.
     *
     * <code>
     * $vary = Vary::parse('Origin');
     *
     * $merged = $vary->merge(
     *     Vary::parse('Accept, Accept-Encoding')
     * );
     *
     * $merged->value(); // Origin, Accept, Accept-Encoding
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::add() To combine field name collections.
     *
     * @param self $vary <p>
     * Vary header to merge.
     * </p>
     *
     * @return self Merged Vary header.
     */
    public function merge (self $vary):self {

        return $this->add(...$vary->names);

    }

    /**
     * ### Returns the stored request header field names
     *
     * A wildcard Vary header contains a single wildcard name.
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Name> Stored field names.
     */
    public function names ():array {

        return $this->names;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Name::value() To retrieve field names.
     * @uses \FireHub\Runtime\Str\SB\Delimiter::implode() To serialize field names.
     */
    public function value ():string {

        $names = [];

        foreach ($this->names as $name)
            $names[] = $name->value();

        return Runtime\Str\SB\Delimiter::implode($names, ', ');

    }

}