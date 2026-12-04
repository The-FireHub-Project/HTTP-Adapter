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
 * ### HTTP representation not an acceptable exception
 *
 * Indicates that none of the available server representations satisfy the client content negotiation preferences.
 *
 * This exception represents a negotiation failure caused by the client representation preferences rather than the
 * absence of available server representations.
 *
 * The exception may be translated into an HTTP 406 Not Acceptable response by the HTTP execution layer.
 * @since 1.0.0
 */
final class NotAcceptableException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'No acceptable HTTP representation is available.';

}