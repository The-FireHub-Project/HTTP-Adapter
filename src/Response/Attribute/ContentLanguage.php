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

use FireHub\Adapter\HTTP\Header\Content\Language;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use Attribute;

/**
 * ### HTTP response content language attribute
 *
 * Declares the natural languages of the intended audience for an HTTP response representation.
 *
 * When declared at the controller class level, the content language represents the default language configuration
 * for its actions.
 *
 * An action method may override the controller-level language configuration by declaring its own content language
 * attribute.
 *
 * This attribute provides declarative response metadata without directly modifying an HTTP response, translating its
 * content, or performing language negotiation.
 *
 * <code>
 * $attribute = new ContentLanguage(
 *     new Language(
 *         new \FireHub\Adapter\HTTP\Header\Item(
 *             new \FireHub\Adapter\HTTP\Header\Language\Tag('en-US')
 *         )
 *     )
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class ContentLanguage implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Language $language <p>
     * Declared HTTP response content language.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Language $language
    ) {}

    /**
     * ### Returns the declared HTTP response content language
     *
     * <code>
     * $attribute = new ContentLanguage(
     *     Language::parse('hr-HR, en-US')
     * );
     *
     * $attribute->language()->value(); // hr-HR, en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Language Declared HTTP response content language.
     */
    public function language ():Language {

        return $this->language;

    }

}