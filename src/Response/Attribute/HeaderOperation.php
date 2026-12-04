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

namespace FireHub\Adapter\HTTP\Response\Attribute;

use FireHub\Adapter\HTTP\Response\Attribute;

/**
 * ### Contract for declarative response header operations
 *
 * Identifies response attributes representing operations on an HTTP response header collection.
 *
 * Header operations are preserved in their declaration order during response metadata compilation.
 *
 * Implementations describe header modifications without applying them directly to an HTTP response.
 * @since 1.0.0
 */
interface HeaderOperation extends Attribute {}