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

use FireHub\Adapter\HTTP\Header\Coding\Content\Value;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use FireHub\Runtime;
use Attribute;

/**
 * ### HTTP response content coding production attribute
 *
 * Declares the content codings supported by a controller or action when producing response content.
 *
 * Available content codings are evaluated during HTTP content negotiation according to the client preferences
 * declared in the Accept-Encoding header.
 *
 * Content codings preserve their original declaration order, allowing the server to express its preferences when
 * multiple content codings are equally acceptable to the client.
 *
 * Identity coding represents response content without an applied content coding transformation.
 *
 * This attribute does not directly encode response content or modify the response Content-Encoding header.
 *
 * Declared content codings remain subject to encoder availability and response eligibility.
 *
 * <code>
 * $attribute = new ProducesEncoding(
 *     Value::parse('br'),
 *     Value::parse('gzip'),
 *     Value::parse('identity')
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class ProducesEncoding implements ResponseAttribute {

    /**
     * ### Available response content codings
     * @since 1.0.0
     *
     * @var non-empty-list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value>
     */
    private array $encodings;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize available content coding indexes.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Preferred server content coding.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value ...$encodings <p>
     * Additional available content codings in descending order of server preference.
     * </p>
     *
     * @return void
     */
    public function __construct (Value $encoding, Value ...$encodings) {

        $this->encodings = [$encoding, ...Runtime\Arr\Access::values($encodings)];

    }

    /**
     * ### Returns the available response content codings
     *
     * Content codings are returned in their original declaration order.
     *
     * <code>
     * $attribute = new ProducesEncoding(
     *     Value::parse('gzip'),
     *     Value::parse('identity')
     * );
     *
     * $attribute->encodings()[0]->value(); // gzip
     * $attribute->encodings()[1]->value(); // identity
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Available response content codings.
     */
    public function encodings ():array {

        return $this->encodings;

    }

    /**
     * ### Returns the preferred server content coding
     *
     * Returns the first declared content coding without evaluating client preferences or encoder availability.
     *
     * <code>
     * $attribute = new ProducesEncoding(
     *     Value::parse('gzip'),
     *     Value::parse('identity')
     * );
     *
     * $attribute->preferred()->value(); // gzip
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Coding\Content\Value Preferred server content coding.
     */
    public function preferred ():Value {

        return $this->encodings[0];

    }

}