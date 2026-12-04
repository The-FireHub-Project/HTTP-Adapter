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

use FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException;

/**
 * ### Effective content negotiation preference
 *
 * Represents the effective client preference for an available representation or one of its properties.
 *
 * Combines the quality weight, matching range specificity, and matching parameter specificity.
 *
 * A preference with a weight of zero represents an unacceptable negotiation candidate.
 *
 * <code>
 * $preference = new Preference(800, 2, 1);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Preference {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param int<0, 1000> $weight <p>
     * Effective client preference weight.
     * </p>
     * @param non-negative-int $specificity [optional] <p>
     * Specificity of the matching preference range.
     * </p>
     * @param non-negative-int $parameter_specificity [optional] <p>
     * Specificity contributed by matching representation parameters.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If a preference component is
     * outside its permitted range.
     *
     * @return void
     */
    public function __construct (
        private int $weight,
        private int $specificity = 0,
        private int $parameter_specificity = 0
    ) {

        if ($weight < 0 || $weight > 1000 || $specificity < 0 || $parameter_specificity < 0)
            throw new InvalidPreferenceException;

    }

    /**
     * ### Returns the effective preference weight
     *
     * <code>
     * new Preference(800, 2)->weight(); // 800
     * </code>
     *
     * @since 1.0.0
     *
     * @return int<0, 1000> Effective client preference weight.
     */
    public function weight ():int {

        return $this->weight;

    }

    /**
     * ### Returns the matching range specificity
     *
     * <code>
     * new Preference(800, 2)->specificity(); // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-negative-int Matching range specificity.
     */
    public function specificity ():int {

        return $this->specificity;

    }

    /**
     * ### Returns the matching parameter specificity
     *
     * <code>
     * new Preference(800, 2, 1)->parameterSpecificity(); // 1
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-negative-int Matching parameter specificity.
     */
    public function parameterSpecificity ():int {

        return $this->parameter_specificity;

    }

    /**
     * ### Determines whether the preference is acceptable
     *
     * <code>
     * new Preference(800)->isAcceptable(); // true
     * new Preference(0)->isAcceptable(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if the preference has a positive weight, false otherwise.
     */
    public function isAcceptable ():bool {

        return $this->weight > 0;

    }

    /**
     * ### Determines whether the preference is more specific than another preference
     *
     * Range specificity takes precedence over parameter specificity.
     *
     * Quality weights are not considered when comparing specificity.
     *
     * <code>
     * $first = new Preference(200, 2);
     * $second = new Preference(900, 1);
     *
     * $first->isMoreSpecificThan($second); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Preference $preference <p>
     * Preference to compare against.
     * </p>
     *
     * @return bool True if this preference is more specific, false otherwise.
     */
    public function isMoreSpecificThan (self $preference):bool {

        return $this->specificity > $preference->specificity
            || (
                $this->specificity === $preference->specificity
                && $this->parameter_specificity > $preference->parameter_specificity
            );

    }

    /**
     * ### Determines whether this preference is preferred to another preference
     *
     * Acceptable preferences take precedence over unacceptable preferences.
     *
     * Preferences with higher quality weights are preferred over preferences with lower quality weights.
     *
     * When quality weights are equal, range specificity and parameter specificity determine the preferred preference.
     *
     * Unacceptable preferences are never preferred over other preferences.
     *
     * <code>
     * $first = new Preference(900, 1);
     * $second = new Preference(500, 2);
     *
     * $first->isPreferredTo($second); // true
     * $second->isPreferredTo($first); // false
     *
     * new Preference(800, 2)->isPreferredTo(new Preference(800, 1)); // true
     * new Preference(800, 2)->isPreferredTo(new Preference(800, 2)); // false
     * new Preference(0, 2)->isPreferredTo(new Preference(0, 1)); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To determine preference acceptability.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isMoreSpecificThan() To compare preference specificity.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Preference $preference <p>
     * Preference to compare against.
     * </p>
     *
     * @return bool True if this preference is preferred to the other preference, false otherwise.
     */
    public function isPreferredTo (self $preference):bool {

        return $this->isAcceptable() && (
                $this->weight > $preference->weight
                || (
                    $this->weight === $preference->weight
                    && $this->isMoreSpecificThan($preference)
                )
            );

    }

}