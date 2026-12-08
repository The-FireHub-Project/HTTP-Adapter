<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package HTTP-Adapter
 */

namespace FireHub\Adapter\HTTP\Response\Encoder;

use FireHub\Adapter\HTTP\Header\ {
    Accept\Matcher\Encoding as EncodingMatcher, Accept\Encoding as AcceptEncoding,
    Coding\Content\Value, Coding\Content
};
use FireHub\Adapter\HTTP\Negotiation\Encoding\Negotiator as EncodingNegotiator;
use FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException;
use FireHub\Adapter\HTTP\Response;

/**
 * ### HTTP response content encoding negotiator
 *
 * Selects an acceptable HTTP content coding for a response according to client preferences, available encoders,
 * explicit server restrictions, and the response compression policy.
 *
 * Client quality preferences determine the preferred content coding.
 *
 * Server compression preferences are used when multiple content codings have equal effective client quality weights.
 *
 * The component never modifies or encodes response bodies.
 *
 * Already encoded responses and responses without a body must be handled separately by the response execution layer.
 * @since 1.0.0
 */
final readonly class Negotiator {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Encoder\Offers $offers <p>
     * Factory responsible for determining available HTTP content codings for a response.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Encoding\Negotiator $negotiator [optional] <p>
     * Content encoding negotiator used to select an acceptable content coding.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding $matcher [optional] <p>
     * Content encoding matcher used to evaluate effective client preferences.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Offers $offers,
        private EncodingNegotiator $negotiator = new EncodingNegotiator,
        private EncodingMatcher $matcher = new EncodingMatcher
    ) {}

    /**
     * ### Negotiates an HTTP response content coding
     *
     * Creates available content-coding offers, applies explicit server restrictions, and evaluates client preferences.
     *
     * If identity is acceptable and has an effective quality weight equal to or greater than the best available
     * compression coding, the server compression preference determines whether identity should be selected.
     *
     * An empty allowed list means that no explicit content-coding restrictions are applied.
     *
     * Returns the selected content coding or throws when no acceptable coding exists.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Offers::create() To create available content coding offers.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Negotiator::restrict() To apply explicit encoding restrictions.
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::match() To evaluate identity acceptability.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Encoding\Negotiator::negotiate() To select the preferred content coding.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response for which a content coding is negotiated.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $accept [optional] <p>
     * Client Accept-Encoding preferences, or null when the header is absent.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $allowed [optional] <p>
     * Explicitly permitted server content codings.
     *
     * An empty list indicates that no explicit restrictions are declared.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException If no acceptable content coding
     * exists.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If a preference is invalid.
     *
     * @return \FireHub\Adapter\HTTP\Header\Coding\Content\Value Selected content coding.
     */
    public function negotiate (Response $response, ?AcceptEncoding $accept = null, array $allowed = []):Value {

        $available = $this->restrict(
            $this->offers->create($response),
            $allowed
        );

        if ($available === [])
            throw new NotAcceptableException;

        $selected = $this->negotiator->negotiate($accept, ...$available)
            ?? throw new NotAcceptableException;

        $identity = new Value(Content::IDENTITY);

        if ($selected->content() === Content::IDENTITY)
            return $selected;

        if ($available[0]->content() !== Content::IDENTITY)
            return $selected;

        $identity_available = false;

        foreach ($available as $encoding) {

            if ($encoding->content() === Content::IDENTITY) {

                $identity_available = true;
                break;

            }

        }

        if (!$identity_available)
            return $selected;

        $identity_preference = $this->matcher->match($identity, $accept);

        if ($identity_preference === null || !$identity_preference->isAcceptable())
            return $selected;

        $selected_preference = $this->matcher->match($selected, $accept);

        if ($selected_preference === null || !$selected_preference->isAcceptable())
            return $selected;

        if ($identity_preference->weight() >= $selected_preference->weight())
            return $identity;

        return $selected;

    }

    /**
     * ### Restricts available HTTP content codings
     *
     * Retains only content codings explicitly permitted by the server.
     *
     * The original server preference order is preserved.
     *
     * An empty allowed list disables restriction filtering.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::content() To compare canonical content codings.
     *
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $available <p>
     * Available HTTP content codings in server preference order.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $allowed <p>
     * Explicitly permitted HTTP content codings.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Restricted content codings.
     */
    private function restrict (array $available, array $allowed):array {

        if ($allowed === [])
            return $available;

        $allowed_codings = [];

        foreach ($allowed as $encoding)
            $allowed_codings[$encoding->content()->value] = true;

        $restricted = [];

        foreach ($available as $encoding)
            if (isset($allowed_codings[$encoding->content()->value]))
                $restricted[] = $encoding;

        return $restricted;

    }

}