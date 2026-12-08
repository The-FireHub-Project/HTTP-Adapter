<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.3
 * @package HTTP-Adapter
 */

namespace FireHub\Adapter\HTTP\Body\Encoder\Exception;

use FireHub\Core\Exception\RuntimeException;

/**
 * ### Represents an invalid HTTP body encoder registration
 * @since 1.0.0
 */
final class InvalidEncoderException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'The HTTP body encoder cannot be registered.';

}