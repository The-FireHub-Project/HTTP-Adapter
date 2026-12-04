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

use FireHub\Adapter\HTTP\Header\Cache\Control;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use Attribute;

/**
 * ### HTTP response cache attribute
 *
 * Declares the Cache-Control directives associated with a controller class or action method.
 *
 * When declared at the controller class level, the cache control configuration represents the default configuration
 * for its actions.
 *
 * An action method may override the controller-level cache control configuration by declaring its own cache attribute.
 *
 * This attribute provides declarative response metadata without directly modifying an HTTP response or performing
 * cache storage, retrieval, or invalidation.
 *
 * <code>
 * $attribute = new Cache(
 *     new Control(
 *         new \FireHub\Adapter\HTTP\Header\Cache\Directive\PublicCache(),
 *         new \FireHub\Adapter\HTTP\Header\Cache\Directive\MaxAge(3600)
 *     )
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Cache implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Cache\Control $control <p>
     * Declared HTTP response cache control configuration.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Control $control
    ) {}

    /**
     * ### Returns the declared HTTP response cache control configuration
     *
     * <code>
     * $attribute = new Cache(
     *     Control::parse('public, max-age=3600')
     * );
     *
     * $attribute->control()->value(); // public, max-age=3600
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Cache\Control Declared HTTP response cache control configuration.
     */
    public function control ():Control {

        return $this->control;

    }

}