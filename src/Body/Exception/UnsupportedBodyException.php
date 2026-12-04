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

namespace FireHub\Adapter\HTTP\Body\Encoder\Exception;

use FireHub\Core\Exception\RuntimeException;

/**
 * ### Unsupported HTTP body exception
 *
 * Thrown when an HTTP message body is incompatible with the encoding capabilities of the selected encoder.
 * @since 1.0.0
 */
final class UnsupportedBodyException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'HTTP body is not supported by the encoder.';

}