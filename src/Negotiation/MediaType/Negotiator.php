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

namespace FireHub\Adapter\HTTP\Negotiation\MediaType;

use FireHub\Adapter\HTTP\Header\ {
    Accept, Accept\Matcher\MediaType as Matcher, Content\Type
};

/**
 * ### HTTP media type negotiator
 *
 * Selects the preferred media type from the available server media types according to the client preferences
 * declared in the Accept header.
 *
 * Available media types are evaluated according to their effective quality weights, range specificity,
 * and parameter specificity.
 *
 * Equally, preferred media types preserve their original server declaration order.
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
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType $matcher [optional] <p>
     * Media type preference matcher.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Matcher $matcher = new Matcher
    ) {}

    /**
     * ### Negotiates the preferred media type
     *
     * Evaluates the available server media types against the client media type preferences.
     *
     * Unacceptable media types and media types without a matching client preference are excluded from the selection.
     *
     * An absent Accept header permits all available media types, preserving their server declaration order.
     *
     * Returns null when no acceptable media type is available.
     *
     * <code>
     * $negotiator = new Negotiator;
     *
     * $selected = $negotiator->negotiate(
     *     Accept::parse('application/json;q=0.9, text/html;q=0.5'),
     *     Type::parse('text/html; charset=utf-8'),
     *     Type::parse('application/json')
     * );
     *
     * $selected?->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType::match() To evaluate available media types.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To exclude unacceptable media types.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isPreferredTo() To compare media type preferences.
     *
     * @param null|\FireHub\Adapter\HTTP\Header\Accept $accept <p>
     * Client media type preferences, or null when the Accept header is absent.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Content\Type ...$available <p>
     * Available server media types in descending order of server preference.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Content\Type Preferred media type, or null if none is acceptable.
     */
    public function negotiate (?Accept $accept, Type ...$available):?Type {

        $selected = null; $best = null;
        foreach ($available as $media_type) {

            $preference = $this->matcher->match(
                $media_type->content(),
                $accept,
                $media_type->attributes()
            );

            if ($preference === null || !$preference->isAcceptable())
                continue;

            if ($best === null || $preference->isPreferredTo($best)) {

                $selected = $media_type;
                $best = $preference;

            }

        }

        return $selected;

    }

}