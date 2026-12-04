<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.3
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Negotiation\Exception;

use FireHub\Core\Exception\RuntimeException;

/**
 * ### No available HTTP representation exception
 *
 * Indicates that the server cannot provide any representation for a required content negotiation operation.
 *
 * This exception represents a server-side configuration or representation availability failure.
 *
 * Unlike a not acceptable exception, this exception is independent of the client content negotiation preferences.
 * @since 1.0.0
 */
final class NoAvailableRepresentationException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'No HTTP representation is available for content negotiation.';

}