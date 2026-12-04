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

use FireHub\Adapter\HTTP\Header\ {
    Name, Value
};
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;

/**
 * ### Abstract HTTP response header attribute
 *
 * Provides a common representation of declarative HTTP response header metadata.
 *
 * Concrete implementations determine how the declared header value is applied to an existing HTTP response
 * header collection.
 *
 * <code>
 * $attribute = new AddHeader(
 *     new Name('X-Content-Type-Options'),
 *     new Value('nosniff')
 * );
 * </code>
 *
 * @since 1.0.0
 */
abstract readonly class Header implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Name $name <p>
     * HTTP response header name.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Value $value <p>
     * HTTP response header value.
     * </p>
     *
     * @return void
     */
    final public function __construct (
        private Name $name,
        private Value $value
    ) {}

    /**
     * ### Returns the declared HTTP header name
     *
     * <code>
     * $attribute = new AddHeader(
     *     new Name('X-Content-Type-Options'),
     *     new Value('nosniff')
     * );
     *
     * $attribute->name()->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Name Declared HTTP header name.
     */
    final public function name ():Name {

        return $this->name;

    }

    /**
     * ### Returns the declared HTTP header value
     *
     * <code>
     * $attribute = new AddHeader(
     *     new Name('X-Content-Type-Options'),
     *     new Value('nosniff')
     * );
     *
     * $attribute->value()->value(); // nosniff
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Value Declared HTTP header value.
     */
    final public function value ():Value {

        return $this->value;

    }

}