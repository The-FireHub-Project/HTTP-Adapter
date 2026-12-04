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

use FireHub\Adapter\HTTP\Header\Language\Tag;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use FireHub\Runtime;
use Attribute;

/**
 * ### HTTP response language production attribute
 *
 * Declares the languages in which a controller or action can produce response content.
 *
 * Available languages are evaluated during HTTP content negotiation according to the client preferences declared in
 * the Accept-Language header.
 *
 * Languages preserve their original declaration order, allowing the server to express its preferences when multiple
 * languages are equally acceptable to the client.
 *
 * This attribute does not directly modify the response Content-Language header or translate response content.
 *
 * <code>
 * #[ProducesLanguage(
 *     new Tag('en-US'),
 *     new Tag('hr-HR'),
 *     new Tag('de-DE')
 * )]
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class ProducesLanguage implements ResponseAttribute {

    /**
     * ### Available response languages
     * @since 1.0.0
     *
     * @var non-empty-list<\FireHub\Adapter\HTTP\Header\Language\Tag>
     */
    private array $languages;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To normalize available language indexes.
     *
     * @param \FireHub\Adapter\HTTP\Header\Language\Tag $language <p>
     * Preferred server language.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Language\Tag ...$languages <p>
     * Additional available languages in descending order of server preference.
     * </p>
     *
     * @return void
     */
    public function __construct (Tag $language, Tag ...$languages) {

        $this->languages = [$language, ...Runtime\Arr\Access::values($languages)];

    }

    /**
     * ### Returns the available response languages
     *
     * Languages are returned in their original declaration order.
     *
     * <code>
     * $attribute = new ProducesLanguage(
     *     new Tag('en-US'),
     *     new Tag('hr-HR')
     * );
     *
     * $attribute->languages()[0]->value(); // en-US
     * $attribute->languages()[1]->value(); // hr-HR
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-list<Tag> Available response languages.
     */
    public function languages ():array {

        return $this->languages;

    }

    /**
     * ### Returns the preferred server language
     *
     * Returns the first declared language without evaluating client language preferences.
     *
     * <code>
     * $attribute = new ProducesLanguage(
     *     new Tag('en-US'),
     *     new Tag('hr-HR')
     * );
     *
     * $attribute->preferred()->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Language\Tag Preferred server language.
     */
    public function preferred ():Tag {

        return $this->languages[0];

    }

}