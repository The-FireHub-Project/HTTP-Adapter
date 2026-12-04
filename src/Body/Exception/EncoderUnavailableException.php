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
 * ### HTTP body encoder unavailable exception
 *
 * Thrown when the underlying encoding implementation or one of its required dependencies is unavailable in the
 * current execution environment.
 * @since 1.0.0
 */
final class EncoderUnavailableException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'HTTP body encoder is unavailable.';

}