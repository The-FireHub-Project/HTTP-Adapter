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

namespace FireHub\Adapter\HTTP\Response\Resolver\Exception;

use FireHub\Core\Exception\RuntimeException;

/**
 * ### Unsupported action result exception
 *
 * Indicates that an action result cannot be converted into an HTTP response by the available response resolvers.
 *
 * This exception may also be thrown when an individual response resolver receives a result that it does not support.
 * @since 1.0.0
 */
final class UnsupportedResultException extends RuntimeException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'Unsupported HTTP response result';

}