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

namespace FireHub\Adapter\HTTP\Negotiation\Encoding;

use FireHub\Adapter\HTTP\Header\ {
    Accept\Encoding as AcceptEncoding,
    Accept\Matcher\Encoding as Matcher,
    Coding\Content\Value
};

/**
 * ### HTTP content encoding negotiator
 *
 * Selects the preferred content coding from the available server content codings according to the client
 * preferences declared in the Accept-Encoding header.
 *
 * Available content codings are evaluated according to their effective quality weights and coding specificity.
 *
 * Equally, preferred content codings preserve their original server declaration order.
 *
 * Identity coding is evaluated according to the special rules implemented by the content-encoding matcher.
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
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding $matcher [optional] <p>
     * Content encoding preference matcher.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Matcher $matcher = new Matcher
    ) {}

    /**
     * ### Negotiates the preferred content coding
     *
     * Evaluates the available server content codings against the client content coding preferences.
     *
     * Unacceptable content codings and content codings without a matching client preference are excluded from the
     * selection.
     *
     * An absent Accept-Encoding header permits all available content codings, preserving their server
     * declaration order.
     *
     * An empty Accept-Encoding header permits only identity coding.
     *
     * Identity coding must be explicitly included among the available server content codings to be selected.
     *
     * Returns null when no acceptable content coding is available.
     *
     * <code>
     * $negotiator = new Negotiator;
     *
     * $selected = $negotiator->negotiate(
     *     AcceptEncoding::parse('gzip, br;q=0.8'),
     *     Value::parse('br'),
     *     Value::parse('gzip'),
     *     Value::parse('identity')
     * );
     *
     * $selected?->value(); // gzip
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::match() To evaluate available content codings.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To exclude unacceptable content codings.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isPreferredTo() To compare content coding preferences.
     *
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $accept <p>
     * Client content coding preferences, or null when the Accept-Encoding header is absent.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value ...$available <p>
     * Available server content codings in descending order of server preference.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If an invalid preference is
     * produced.
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Coding\Content\Value Preferred content coding, or null if none is
     * acceptable.
     */
    public function negotiate (?AcceptEncoding $accept, Value ...$available):?Value {

        $selected = null; $best = null;
        foreach ($available as $encoding) {

            $preference = $this->matcher->match($encoding, $accept);

            if ($preference === null || !$preference->isAcceptable())
                continue;

            if ($best === null || $preference->isPreferredTo($best)) {

                $selected = $encoding;
                $best = $preference;

            }

        }

        return $selected;

    }

}