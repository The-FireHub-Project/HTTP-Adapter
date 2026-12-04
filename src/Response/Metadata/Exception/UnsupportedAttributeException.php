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

namespace FireHub\Adapter\HTTP\Response\Metadata\Exception;

use FireHub\Core\Exception\RuntimeException;

/**
 * ### Unsupported response attribute exception
 *
 * Thrown when the response metadata compiler encounters an unsupported response attribute.
 * @since 1.0.0
 */
final class UnsupportedAttributeException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'Unsupported HTTP response attribute';

}