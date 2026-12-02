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

namespace FireHub\Adapter\HTTP\Body\Factory;

use FireHub\Adapter\HTTP\Body\ {
    Factory, Str as StringBody
};

/**
 * ### String-based HTTP body factory
 *
 * Creates HTTP bodies that store their content as PHP strings.
 *
 * The supplied content is preserved without modification, serialization, encoding, or escaping.
 *
 * This factory is suitable for prepared content that can be stored entirely in memory.
 *
 * <code>
 * $factory = new Str;
 *
 * $body = $factory->create('Hello FireHub!');
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Str implements Factory {

    /**
     * ### Creates a string-based HTTP body
     *
     * Wraps the supplied content in a string-based HTTP body without modifying its contents.
     *
     * Both textual and binary content are supported, including empty strings.
     *
     * <code>
     * $factory = new Str;
     *
     * $body = $factory->create('Hello FireHub!');
     *
     * $body->contents(); // 'Hello FireHub!'
     * $body->size(); // 14
     * </code>
     *
     * @since 1.0.0
     *
     * @param string $content <p>
     * Prepared content to be stored within the HTTP body.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Body\Str Created string-based HTTP body.
     */
    public function create (string $content):StringBody {

        return new StringBody($content);

    }

}