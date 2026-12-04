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

use FireHub\Adapter\HTTP\Header\Name;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use Attribute;

/**
 * ### Removes an HTTP response header
 *
 * Declares the removal of all existing HTTP response header values associated with the specified header name.
 *
 * When the specified header does not exist, the response header collection remains unchanged.
 *
 * Multiple instances may be declared on the same controller class or action method.
 *
 * This attribute provides declarative response metadata without directly modifying an HTTP response.
 *
 * <code>
 * $attribute = new RemoveHeader(
 *     new Name('X-Powered-By')
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class RemoveHeader implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Name $name <p>
     * HTTP response header name to remove.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Name $name
    ) {}

    /**
     * ### Returns the HTTP header name to remove
     *
     * <code>
     * $attribute = new RemoveHeader(
     *     new Name('X-Powered-By')
     * );
     *
     * $attribute->name()->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Name HTTP header name to remove.
     */
    public function name ():Name {

        return $this->name;

    }

}