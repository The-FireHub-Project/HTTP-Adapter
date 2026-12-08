<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.1
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Negotiation;

/**
 * ### HTTP content negotiation phase
 *
 * Determines which representation dimensions are evaluated during content negotiation.
 *
 * Early negotiation evaluates representation characteristics required before response generation.
 *
 * Complete negotiation evaluates all representation characteristics, including content coding.
 * @since 1.0.0
 */
enum Phase {

    /**
     * ### Early content negotiation
     *
     * Evaluates media type and language preferences without evaluating content coding preferences.
     * @since 1.0.0
     */
    case EARLY;

    /**
     * ### Complete content negotiation
     *
     * Evaluates media type, language, and content coding preferences.
     * @since 1.0.0
     */
    case COMPLETE;

}