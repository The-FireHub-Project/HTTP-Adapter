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
    Media\MediaType as MediaTypeHeader, Media\Range,
    Parameter\Quality,
    Accept, Attributes, Item, Parameter
};
use FireHub\Adapter\HTTP\Negotiation\Preference;
use FireHub\Runtime;

/**
 * ### HTTP media type preference matcher
 *
 * Determines the effective client preference for an available media type by evaluating the media ranges and
 * parameters declared in the Accept header.
 *
 * More specific matching ranges take precedence over less specific ranges regardless of their quality weights.
 *
 * Matching media parameters increases the specificity of otherwise equally specific media ranges.
 * @since 1.0.0
 */
final readonly class MediaType {

    /**
     * ### Determines the effective preference for a media type
     *
     * An absent Accept header permits any available media type with the default preference weight.
     *
     * When multiple media ranges match the available media type, the most specific matching range determines its
     * effective preference.
     *
     * Equally specific matching ranges preserve their original declaration order.
     *
     * <code>
     * $matcher = new MediaType;
     *
     * $preference = $matcher->match(
     *     MediaTypeHeader::parse('text/html'),
     *     Accept::parse('text/*;q=0.9, text/html;q=0.2')
     * );
     *
     * $preference?->weight(); // 200
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType::matchItem() To evaluate an accepted media range.
     * @uses \FireHub\Adapter\HTTP\Header\Items::all() To retrieve accepted media ranges.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isMoreSpecificThan() To compare matching preferences.
     *
     * @param \FireHub\Adapter\HTTP\Header\Media\MediaType $media_type <p>
     * Available media type.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept $accept <p>
     * Client media type preferences, or null when the Accept header is absent.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Attributes $parameters [optional] <p>
     * Parameters associated with the available media type.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Effective preference, or null if no range matches.
     */
    public function match (MediaTypeHeader $media_type, ?Accept $accept, Attributes $parameters = new Attributes):?Preference {

        if ($accept === null)
            return new Preference(1000);

        $best = null;

        foreach ($accept->all() as $item) {

            $preference = $this->matchItem(
                $media_type,
                $parameters,
                $item
            );

            if ($preference === null)
                continue;

            if ($best === null || $preference->isMoreSpecificThan($best))
                $best = $preference;

        }

        return $best;

    }

    /**
     * ### Evaluates an individual accepted media range
     *
     * Verifies the media range and its required parameters against the available media type.
     *
     * The quality parameter determines the preference weight but does not contribute to parameter specificity.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType::matchesParameter() To match media parameters.
     * @uses \FireHub\Adapter\HTTP\Header\Item::content() To retrieve the accepted media range.
     * @uses \FireHub\Adapter\HTTP\Header\Item::attributes() To retrieve media range attributes.
     * @uses \FireHub\Adapter\HTTP\Header\Media\MediaType::mediaType() To retrieve the underlying media type.
     * @uses \FireHub\Adapter\HTTP\Header\Media\Range::matches() To match the available media type.
     * @uses \FireHub\Adapter\HTTP\Header\Media\Range::specificity() To retrieve media range specificity.
     * @uses \FireHub\Adapter\HTTP\Header\Parameter\Quality::weight() To retrieve the quality weight.
     *
     * @param \FireHub\Adapter\HTTP\Header\Media\MediaType $media_type <p>
     * Available media type.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Attributes $parameters <p>
     * Parameters associated with the available media type.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Item $item <p>
     * Accepted media range and its associated attributes.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Matching preference, or null if not matched.
     */
    private function matchItem (MediaTypeHeader $media_type, Attributes $parameters, Item $item):?Preference {

        $range = $item->content();

        if (!$range instanceof Range || !$range->matches($media_type->mediaType()))
            return null;

        $weight = 1000;
        $parameter_specificity = 0;

        foreach ($item->attributes()->all() as $attribute) {

            if ($attribute instanceof Quality) {

                $weight = $attribute->weight();

                continue;

            }

            if (!$attribute instanceof Parameter || !$this->matchesParameter($attribute, $parameters))
                return null;

            $parameter_specificity++;

        }

        return new Preference(
            $weight,
            $range->specificity(),
            $parameter_specificity
        );

    }

    /**
     * ### Determines whether a required media parameter is available
     *
     * Parameter names are compared case-insensitive.
     *
     * Charset parameter values are compared case-insensitively, while other parameter values are compared
     * case-sensitively unless additional parameter-specific matching rules are introduced.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Parameter::name() To retrieve parameter names.
     * @uses \FireHub\Adapter\HTTP\Header\Parameter::content() To retrieve parameter values.
     * @uses \FireHub\Adapter\HTTP\Header\Name::equalsIgnoreCase() To compare parameter names.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize case-insensitive parameter values.
     *
     * @param \FireHub\Adapter\HTTP\Header\Parameter $required <p>
     * Parameter required by the accepted media range.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Attributes $available <p>
     * Parameters associated with the available media type.
     * </p>
     *
     * @return bool True if a matching parameter is available, false otherwise.
     */
    private function matchesParameter (Parameter $required, Attributes $available):bool {

        foreach ($available->all() as $parameter) {

            if (!$parameter instanceof Parameter || !$required->name()->equalsIgnoreCase($parameter->name()))
                continue;

            $required_value = $required->content()->value();
            $available_value = $parameter->content()->value();

            if (Runtime\Str\SB\Casing::toLower($required->name()->value()) === 'charset')
                return Runtime\Str\SB\Casing::toLower($required_value)
                    === Runtime\Str\SB\Casing::toLower($available_value);

            return $required_value === $available_value;

        }

        return false;

    }

}