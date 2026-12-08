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

namespace FireHub\Adapter\HTTP\Negotiation;

use FireHub\Adapter\HTTP\Header\ {
    Coding\Content\Value as Encoding, Content\Type, Language\Tag
};
use FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException;

/**
 * ### HTTP content negotiation selection
 *
 * Represents an acceptable server representation and its effective client preferences.
 *
 * Combines media type, language, and content coding preferences into a single negotiation result.
 *
 * The combined quality weight is calculated by multiplying the individual preference weights.
 *
 * Equally weighted selections are compared according to media type, language, and content coding specificity.
 *
 * <code>
 * $selection = new Selection(
 *     new Representation(Type::parse('application/json')),
 *     new Preference(1000, 2),
 *     new Preference(1000),
 *     new Preference(1000)
 * );
 *
 * $selection->weight(); // 1000000000
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Selection {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To validate effective preferences.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Representation $representation <p>
     * Selected server representation.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Preference $media_type_preference <p>
     * Effective media type preference.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Preference $language_preference <p>
     * Effective language preference.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Negotiation\Preference $encoding_preference [optional] <p>
     * Effective content coding preference, or null when content coding negotiation has not been performed.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException
     * If any effective preference is unacceptable.
     *
     * @return void
     */
    public function __construct (
        private Representation $representation,
        private Preference $media_type_preference,
        private Preference $language_preference,
        private ?Preference $encoding_preference
    ) {

        if (!$media_type_preference->isAcceptable())
            throw new InvalidSelectionException(
                'The selected media type preference must be acceptable.'
            );

        if (!$language_preference->isAcceptable())
            throw new InvalidSelectionException(
                'The selected language preference must be acceptable.'
            );

        if ($encoding_preference !== null && !$encoding_preference->isAcceptable())
            throw new InvalidSelectionException(
                'The selected content coding preference must be acceptable.'
            );

    }

    /**
     * ### Returns the selected server representation
     *
     * <code>
     * $selection->representation();
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Representation Selected server representation.
     */
    public function representation ():Representation {

        return $this->representation;

    }

    /**
     * ### Returns the selected media type
     *
     * <code>
     * $selection->mediaType()->value(); // text/html; charset=utf-8
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Representation::mediaType() To retrieve the representation media type.
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Type Selected media type.
     */
    public function mediaType ():Type {

        return $this->representation->mediaType();

    }

    /**
     * ### Returns the selected language
     *
     * <code>
     * $selection->language()?->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Representation::language() To retrieve the representation language.
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Language\Tag Selected language, or null if not declared.
     */
    public function language ():?Tag {

        return $this->representation->language();

    }

    /**
     * ### Checks if content coding negotiation has been performed
     * @since 1.0.0
     *
     * @return bool True if a content coding has been negotiated, false otherwise.
     */
    public function hasEncoding ():bool {

        return $this->encoding_preference !== null;

    }

    /**
     * ### Returns the negotiated content coding
     *
     * Returns null when content coding negotiation has not been performed.
     *
     * <code>
     * $selection->encoding()->value(); // gzip
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Representation::encoding() To retrieve the representation content coding.
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Coding\Content\Value Selected content coding.
     */
    public function encoding ():?Encoding {

        return $this->encoding_preference === null
            ? null
            : $this->representation->encoding();

    }

    /**
     * ### Returns the effective media type preference
     *
     * <code>
     * $selection->mediaTypePreference()->weight(); // 1000
     * $selection->mediaTypePreference()->specificity(); // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Preference Effective media type preference.
     */
    public function mediaTypePreference ():Preference {

        return $this->media_type_preference;

    }

    /**
     * ### Returns the effective language preference
     *
     * <code>
     * $selection->languagePreference()->weight(); // 800
     * $selection->languagePreference()->specificity(); // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Preference Effective language preference.
     */
    public function languagePreference ():Preference {

        return $this->language_preference;

    }

    /**
     * ### Returns the effective content coding preference
     *
     * Returns null when content coding negotiation has not been performed.
     *
     * <code>
     * $selection->encodingPreference()->weight(); // 900
     * $selection->encodingPreference()->specificity(); // 1
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Preference Effective content coding preference.
     */
    public function encodingPreference ():?Preference {

        return $this->encoding_preference;

    }

    /**
     * ### Returns the combined representation quality weight
     *
     * Multiplies the effective media type, language, and content coding quality weights.
     *
     * The combined weight preserves integer precision without normalization or rounding.
     *
     * <code>
     * $selection = new Selection(
     *     new Representation(Type::parse('text/html')),
     *     new Preference(1000, 2),
     *     new Preference(800),
     *     new Preference(900)
     * );
     *
     * $selection->weight(); // 720000000
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::weight() To retrieve individual quality weights.
     *
     * @return int<1, 1000000000> Combined representation quality weight.
     */
    public function weight ():int {

        /** @var int<1, 1000000000> */
        return $this->media_type_preference->weight()
            * $this->language_preference->weight()
            * ($this->encoding_preference?->weight() ?? 1000);

    }

    /**
     * ### Determines whether this selection is preferred to another selection
     *
     * Selections with higher combined quality weights are preferred over selections with lower weights.
     *
     * Equally weighted selections are compared according to media type, language, and content coding specificity.
     *
     * Equally, preferred selections are not considered preferred over one another, allowing the original
     * server declaration order to be preserved.
     *
     * Content coding specificity is compared only when both selections contain an effective content coding preference.
     *
     * <code>
     * $first = new Selection(
     *     new Representation(Type::parse('text/html')),
     *     new Preference(1000, 2),
     *     new Preference(500),
     *     new Preference(1000)
     * );
     *
     * $second = new Selection(
     *     new Representation(Type::parse('application/json')),
     *     new Preference(800, 2),
     *     new Preference(900),
     *     new Preference(1000)
     * );
     *
     * $second->isPreferredTo($first); // true
     * $first->isPreferredTo($second); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Selection::weight() To compare combined quality weights.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isMoreSpecificThan() To compare preference specificity.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Selection $selection <p>
     * Selection to compare against.
     * </p>
     *
     * @return bool True if this selection is preferred to the other selection, false otherwise.
     */
    public function isPreferredTo (self $selection):bool {

        $weight = $this->weight();
        $other_weight = $selection->weight();

        if ($weight !== $other_weight)
            return $weight > $other_weight;

        if ($this->media_type_preference->isMoreSpecificThan($selection->media_type_preference))
            return true;

        if ($selection->media_type_preference->isMoreSpecificThan($this->media_type_preference))
            return false;

        if ($this->language_preference->isMoreSpecificThan($selection->language_preference))
            return true;

        if ($selection->language_preference->isMoreSpecificThan($this->language_preference))
            return false;

        if ($this->encoding_preference === null || $selection->encoding_preference === null)
            return false;

        return $this->encoding_preference->isMoreSpecificThan($selection->encoding_preference);

    }

}