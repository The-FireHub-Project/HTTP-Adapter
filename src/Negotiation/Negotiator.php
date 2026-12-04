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

namespace FireHub\Adapter\HTTP\Negotiation;

use FireHub\Adapter\HTTP\Header\Accept\Matcher\ {
    Encoding, Language, MediaType
};
use FireHub\Adapter\HTTP\Negotiation\Exception\ {
    NoAvailableRepresentationException, NotAcceptableException
};

/**
 * ### HTTP content negotiator
 *
 * Selects the preferred server representation according to the client media type, language, and
 * content coding preferences.
 *
 * Each available representation is evaluated independently across all negotiation dimensions.
 *
 * Representations with unacceptable preferences in any negotiation dimension are excluded.
 *
 * Equally, preferred representations preserve their original server declaration order.
 *
 * <code>
 * $negotiator = new Negotiator;
 *
 * $selection = $negotiator->negotiate($preferences, $offers);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Negotiator {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType $media_type [optional] <p>
     * Media type preference matcher.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Language $language [optional] <p>
     * Language preference matcher.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding $encoding [optional] <p>
     * Content coding preference matcher.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private MediaType $media_type = new MediaType,
        private Language $language = new Language,
        private Encoding $encoding = new Encoding
    ) {}

    /**
     * ### Negotiates the preferred server representation
     *
     * Evaluates each available server representation against the client content negotiation preferences.
     *
     * Only representations acceptable across all negotiation dimensions are considered for selection.
     *
     * Equally, preferred representations preserve their original server declaration order.
     *
     * Returns null when no acceptable representation is available.
     *
     * <code>
     * $preferences = Preferences::fromHeaders($request->headers());
     *
     * $offers = new Offers(
     *     new Representation(Type::parse('text/html')),
     *     new Representation(Type::parse('application/json'))
     * );
     *
     * $selection = (new Negotiator)->negotiate($preferences, $offers);
     *
     * $selection?->mediaType()->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Negotiator::evaluate() To evaluate individual representations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Selection::isPreferredTo() To compare acceptable selections.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Preferences $preferences <p>
     * Client content negotiation preferences.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Offers $offers <p>
     * Available server representations.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException If an invalid representation
     * selection is produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Selection Preferred selection, or null if none is acceptable.
     */
    public function negotiate (Preferences $preferences, Offers $offers):?Selection {

        $best = null;

        foreach ($offers as $representation) {

            $selection = $this->evaluate($preferences, $representation);

            if ($selection === null)
                continue;

            if ($best === null || $selection->isPreferredTo($best))
                $best = $selection;

        }

        return $best;

    }

    /**
     * ### Negotiates an acceptable HTTP representation or fails
     *
     * Selects an available server representation according to the client content negotiation preferences.
     *
     * An empty representation collection represents a server-side availability failure.
     *
     * When server representations are available but none satisfy the client preferences, a not acceptable exception
     * is thrown.
     *
     * <code>
     * $negotiator = new Negotiator;
     *
     * $selection = $negotiator->negotiateOrFail(
     *     new Preferences(
     *         media_type: Accept::parse('application/json')
     *     ),
     *     new Offers(
     *         new Representation(Type::parse('text/html')),
     *         new Representation(Type::parse('application/json'))
     *     )
     * );
     *
     * $selection->mediaType()->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers::isEmpty() To determine server representation availability.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Negotiator::negotiate() To select an acceptable representation.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Preferences $preferences <p>
     * Client content negotiation preferences.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Offers $offers <p>
     * Available server representations.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NoAvailableRepresentationException If no server
     * representations are available.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException If none of the available server
     * representations satisfy the client preferences.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException If an invalid representation
     * selection is produced.
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Selection Selected HTTP representation.
     */
    public function negotiateOrFail (Preferences $preferences, Offers $offers):Selection {

        if ($offers->isEmpty())
            throw new NoAvailableRepresentationException;

        return $this->negotiate($preferences, $offers)
            ?? throw new NotAcceptableException;

    }

    /**
     * ### Evaluates an individual server representation
     *
     * Determines the effective media type, language, and content coding preferences for the representation.
     *
     * Representations without a declared language receive a neutral language preference.
     *
     * Returns null if any negotiation dimension is unacceptable.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\MediaType::match() To evaluate media type preferences.
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Language::match() To evaluate language preferences.
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::match() To evaluate content coding preferences.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To determine preference acceptability.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Preferences $preferences <p>
     * Client content negotiation preferences.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Representation $representation <p>
     * Available server representation.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException If an invalid representation
     * selection is produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Selection Representation selection, or null if unacceptable.
     */
    private function evaluate (Preferences $preferences, Representation $representation):?Selection {

        $media_type = $this->media_type->match(
            $representation->mediaType()->content(),
            $preferences->mediaType(),
            $representation->mediaType()->attributes()
        );

        if ($media_type === null || !$media_type->isAcceptable())
            return null;

        $language = $representation->language();

        $language_preference = $language === null
            ? new Preference(1000)
            : $this->language->match($language, $preferences->language());

        if ($language_preference === null || !$language_preference->isAcceptable())
            return null;

        $encoding = $this->encoding->match(
            $representation->encoding(),
            $preferences->encoding()
        );

        if ($encoding === null || !$encoding->isAcceptable())
            return null;

        return new Selection(
            $representation,
            $media_type,
            $language_preference,
            $encoding
        );

    }

}