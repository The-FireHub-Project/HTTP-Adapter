<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Negotiation\Language;

use FireHub\Adapter\HTTP\Header\ {
    Accept\Language as AcceptLanguage,
    Accept\Matcher\Language as Matcher,
    Language\Tag
};

/**
 * ### HTTP language negotiator
 *
 * Selects the preferred language from the available server languages according to the client preferences
 * declared in the Accept-Language header.
 *
 * Available languages are evaluated according to their effective quality weights and range specificity.
 *
 * Equally, preferred languages preserve their original server declaration order.
 *
 * <code>
 * $negotiator = new Negotiator;
 * $negotiator = new Negotiator(new Matcher);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Negotiator {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Language $matcher [optional] <p>
     * Language preference matcher.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Matcher $matcher = new Matcher
    ) {}

    /**
     * ### Negotiates the preferred language
     *
     * Evaluates the available server languages against the client language preferences.
     *
     * Unacceptable languages and languages without a matching client preference are excluded from the selection.
     *
     * An absent Accept-Language header permits all available languages, preserving their server declaration order.
     *
     * Returns null when no acceptable language is available.
     *
     * <code>
     * $negotiator = new Negotiator;
     *
     * $selected = $negotiator->negotiate(
     *     AcceptLanguage::parse('hr;q=0.9, en-US;q=0.5'),
     *     new Tag('en-US'),
     *     new Tag('hr-HR'),
     *     new Tag('hr-BA')
     * );
     *
     * $selected?->value(); // hr-HR
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Language::match() To evaluate available languages.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To exclude unacceptable languages.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isPreferredTo() To compare language preferences.
     *
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Language $accept <p>
     * Client language preferences, or null when the Accept-Language header is absent.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Language\Tag ...$available <p>
     * Available server languages in descending order of server preference.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Language\Tag Preferred language, or null if none is acceptable.
     */
    public function negotiate (?AcceptLanguage $accept, Tag ...$available):?Tag {

        $selected = null; $best = null;
        foreach ($available as $language) {

            $preference = $this->matcher->match($language, $accept);

            if ($preference === null || !$preference->isAcceptable())
                continue;

            if ($best === null || $preference->isPreferredTo($best)) {

                $selected = $language;
                $best = $preference;

            }

        }

        return $selected;

    }

}