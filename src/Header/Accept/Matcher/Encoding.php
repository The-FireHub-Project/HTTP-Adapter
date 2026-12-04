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
    Accept\Encoding as AcceptEncoding,
    Coding\Content\Value, Coding\Content\Wildcard,
    Parameter\Quality,
    Item
};
use FireHub\Adapter\HTTP\Negotiation\Preference;
use FireHub\Runtime;

/**
 * ### HTTP content encoding preference matcher
 *
 * Determines the effective client preference for an available content coding by evaluating the content codings
 * declared in the Accept-Encoding header.
 *
 * Explicit content-coding preferences take precedence over wildcard preferences regardless of their quality weights.
 *
 * Identity coding is evaluated according to the special rules defined by RFC 9110, Section 12.5.3.
 * @since 1.0.0
 */
final readonly class Encoding {

    /**
     * ### Determines the effective preference for a content coding
     *
     * An absent Accept-Encoding header permits any available content coding with the default preference weight.
     *
     * An empty Accept-Encoding header permits only identity coding.
     *
     * Identity coding is acceptable by default unless explicitly excluded by an identity preference or by a wildcard
     * preference with a quality weight of zero.
     *
     * Equally specific matching preferences preserve their original declaration order.
     *
     * <code>
     * $matcher = new Encoding;
     *
     * $preference = $matcher->match(
     *     Value::parse('gzip'),
     *     AcceptEncoding::parse('*;q=0.8, gzip;q=0.5')
     * );
     *
     * $preference?->weight(); // 500
     * $preference?->specificity(); // 1
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::matchItem() To evaluate a content coding.
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::isIdentity() To identify identity coding.
     * @uses \FireHub\Adapter\HTTP\Header\Items::all() To retrieve accepted content codings.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isMoreSpecificThan() To compare matching preferences.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To determine preference acceptability.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Available content coding.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $accept <p>
     * Client content coding preferences, or null when the Accept-Encoding header is absent.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Effective preference, or null if no coding matches.
     */
    public function match (Value $encoding, ?AcceptEncoding $accept):?Preference {

        if ($accept === null)
            return new Preference(1000);

        $best = null;

        foreach ($accept->all() as $item) {

            $preference = $this->matchItem($encoding, $item);

            if ($preference === null)
                continue;

            if ($best === null || $preference->isMoreSpecificThan($best))
                $best = $preference;

        }

        if (!$this->isIdentity($encoding))
            return $best;

        if ($best === null)
            return new Preference(1000);

        if ($best->specificity() === 0 && $best->isAcceptable())
            return new Preference(1000);

        return $best;

    }

    /**
     * ### Evaluates an individual accepted content coding
     *
     * Exact content-coding matches have specificity of one, while wildcard matches have specificity of zero.
     *
     * Content coding preferences do not contribute to parameter specificity.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::weight() To retrieve the quality weight.
     * @uses \FireHub\Adapter\HTTP\Header\Item::content() To retrieve the accepted content coding.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize content coding values.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Available content coding.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Item $item <p>
     * Accepted content coding and its associated attributes.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Matching preference, or null if not matched.
     */
    private function matchItem (Value $encoding, Item $item):?Preference {

        $content = $item->content();

        if ($content instanceof Wildcard)
            return new Preference($this->weight($item));

        if (!$content instanceof Value)
            return null;

        if (Runtime\Str\SB\Casing::toLower($content->value()) !== Runtime\Str\SB\Casing::toLower($encoding->value()))
            return null;

        return new Preference($this->weight($item), 1);

    }

    /**
     * ### Returns the quality weight of an accepted content coding
     *
     * A content coding without an explicit quality parameter has the default quality weight of 1000.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Item::attributes() To retrieve content coding attributes.
     * @uses \FireHub\Adapter\HTTP\Header\Parameter\Quality::weight() To retrieve the quality weight.
     *
     * @param \FireHub\Adapter\HTTP\Header\Item $item <p>
     * Accepted content coding and its associated attributes.
     * </p>
     *
     * @return int<0, 1000> Content coding quality weight.
     */
    private function weight (Item $item):int {

        foreach ($item->attributes()->all() as $attribute)
            if ($attribute instanceof Quality)
                return $attribute->weight();

        return 1000;

    }

    /**
     * ### Determines whether the content coding represents identity coding
     *
     * Identity coding represents the absence of a content-coding transformation.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the content coding value.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Content coding to evaluate.
     * </p>
     *
     * @return bool True if the content coding represents identity coding, false otherwise.
     */
    private function isIdentity (Value $encoding):bool {

        return Runtime\Str\SB\Casing::toLower($encoding->value()) === 'identity';

    }

}