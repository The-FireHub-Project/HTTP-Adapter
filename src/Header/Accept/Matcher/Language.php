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

namespace FireHub\Adapter\HTTP\Header\Accept\Matcher;

use FireHub\Adapter\HTTP\Header\ {
    Accept\Language as AcceptLanguage,
    Language\Range, Language\Tag,
    Parameter\Quality,
    Item
};
use FireHub\Adapter\HTTP\Negotiation\Preference;

/**
 * ### HTTP language preference matcher
 *
 * Determines the effective client preference for an available language tag by evaluating the language ranges
 * declared in the Accept-Language header.
 *
 * Language ranges are matched using basic language filtering as defined by RFC 4647, Section 3.3.1.
 *
 * More specific matching ranges take precedence over less specific ranges regardless of their quality weights.
 * @since 1.0.0
 */
final readonly class Language {

    /**
     * ### Determines the effective preference for a language tag
     *
     * An absent Accept-Language header permits any available language with the default preference weight.
     *
     * When multiple language ranges match the available language tag, the most specific matching range determines
     * its effective preference.
     *
     * Equally specific matching ranges preserve their original declaration order.
     *
     * <code>
     * $matcher = new Language;
     *
     * $preference = $matcher->match(
     *     new Tag('en-US'),
     *     AcceptLanguage::parse('en;q=0.9, en-US;q=0.2')
     * );
     *
     * $preference?->weight(); // 200
     * $preference?->specificity(); // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Language::matchItem() To evaluate a language range.
     * @uses \FireHub\Adapter\HTTP\Header\Items::all() To retrieve accepted language ranges.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isMoreSpecificThan() To compare matching preferences.
     *
     * @param \FireHub\Adapter\HTTP\Header\Language\Tag $language <p>
     * Available language tag.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Language $accept <p>
     * Client language preferences, or null when the Accept-Language header is absent.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException
     * If an invalid preference is produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Effective preference, or null if no range matches.
     */
    public function match (Tag $language, ?AcceptLanguage $accept):?Preference {

        if ($accept === null)
            return new Preference(1000);

        $best = null;

        foreach ($accept->all() as $item) {

            $preference = $this->matchItem($language, $item);

            if ($preference === null)
                continue;

            if ($best === null || $preference->isMoreSpecificThan($best))
                $best = $preference;

        }

        return $best;

    }

    /**
     * ### Evaluates an individual accepted language range
     *
     * Verifies whether the accepted language range matches the available language tag and determines its effective
     * quality weight and range specificity.
     *
     * Language ranges do not contribute to parameter specificity.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Item::content() To retrieve the accepted language range.
     * @uses \FireHub\Adapter\HTTP\Header\Item::attributes() To retrieve language range attributes.
     * @uses \FireHub\Adapter\HTTP\Header\Language\Range::matches() To match the available language tag.
     * @uses \FireHub\Adapter\HTTP\Header\Language\Range::specificity() To retrieve language range specificity.
     * @uses \FireHub\Adapter\HTTP\Header\Parameter\Quality::weight() To retrieve the quality weight.
     *
     * @param \FireHub\Adapter\HTTP\Header\Language\Tag $language <p>
     * Available language tag.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Item $item <p>
     * Accepted language range and its associated attributes.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException
     * If an invalid preference is produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Matching preference, or null if not matched.
     */
    private function matchItem (Tag $language, Item $item):?Preference {

        $range = $item->content();

        if (!$range instanceof Range || !$range->matches($language))
            return null;

        $weight = 1000;

        foreach ($item->attributes()->all() as $attribute)
            if ($attribute instanceof Quality) {

                $weight = $attribute->weight();

                break;

            }

        return new Preference(
            $weight,
            $range->specificity()
        );

    }

}