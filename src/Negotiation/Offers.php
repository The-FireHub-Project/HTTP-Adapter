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

use FireHub\Core\Boundary\Type\Enumerable;
use FireHub\Runtime;
use ArrayIterator, Countable, Traversable;

/**
 * ### Available HTTP representation offers
 *
 * Immutable collection of server representations available for HTTP content negotiation.
 *
 * Representations preserve their original declaration order, allowing the server to express its preferences when
 * multiple representations are equally acceptable to the client.
 *
 * Each representation describes an explicitly available combination of media type, language, and content coding.
 *
 * Empty collections are permitted and represent the absence of available server representations.
 *
 * <code>
 * $offers = new Offers(
 *     new Representation(Type::parse('text/html')),
 *     new Representation(Type::parse('application/json'))
 * );
 *
 * $offers->count(); // 2
 * </code>
 *
 * @since 1.0.0
 *
 * @implements \FireHub\Core\Boundary\Type\Enumerable<int, Representation>
 */
final readonly class Offers implements Countable, Enumerable {

    /**
     * ### Available server representations
     * @since 1.0.0
     *
     * @var list<\FireHub\Adapter\HTTP\Negotiation\Representation>
     */
    private array $representations;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize representation collection indexes.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Representation ...$representations <p>
     * Available server representations in descending order of server preference.
     * </p>
     *
     * @return void
     */
    public function __construct (Representation ...$representations) {

        $this->representations = Runtime\Arr\Access::values($representations);

    }

    /**
     * ### Creates an empty collection of representation offers
     *
     * <code>
     * $offers = Offers::empty();
     *
     * $offers->isEmpty(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Empty representation offers.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Returns all available server representations
     *
     * Representations are returned in their original declaration order.
     *
     * <code>
     * $offers = new Offers(
     *     new Representation(Type::parse('text/html')),
     *     new Representation(Type::parse('application/json'))
     * );
     *
     * $offers->all()[0]->mediaType()->value(); // text/html
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Negotiation\Representation> Available server representations.
     */
    public function all ():array {

        return $this->representations;

    }

    /**
     * ### Returns the number of available server representations
     *
     * <code>
     * $offers = new Offers(
     *     new Representation(Type::parse('text/html')),
     *     new Representation(Type::parse('application/json'))
     * );
     *
     * $offers->count(); // 2
     * count($offers); // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Inspection::count() To count available server representations.
     *
     * @return non-negative-int Number of available server representations.
     */
    public function count ():int {

        return Runtime\Arr\Inspection::count($this->representations);

    }

    /**
     * ### Determines whether no server representations are available
     *
     * <code>
     * $offers = Offers::empty();
     *
     * $offers->isEmpty(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if no server representations are available, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->representations === [];

    }

    /**
     * ### Returns the preferred server representation
     *
     * Returns the first declared representation without evaluating client preferences.
     *
     * <code>
     * $offers = new Offers(
     *     new Representation(Type::parse('text/html')),
     *     new Representation(Type::parse('application/json'))
     * );
     *
     * $offers->preferred()?->mediaType()->value(); // text/html
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Representation Preferred server representation, or null if empty.
     */
    public function preferred ():?Representation {

        return $this->representations[0] ?? null;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($offers as $representation) {
     *
     *     echo $representation->mediaType()->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     */
    public function getIterator ():Traversable {

        return yield from $this->representations;

    }

}