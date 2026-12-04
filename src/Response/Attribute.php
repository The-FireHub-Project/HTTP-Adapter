<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=7.4
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Response;

/**
 * ### HTTP response attribute
 *
 * Identifies declarative metadata associated with HTTP response configuration and processing.
 *
 * Response attributes describe response requirements, properties, or supported representations without directly
 * performing response creation, modification, or content negotiation.
 *
 * Implementations may be associated with controller classes or action methods.
 *
 * Response attributes are intended to be discovered and compiled during application initialization.
 * @since 1.0.0
 */
interface Attribute {}