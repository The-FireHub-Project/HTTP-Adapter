<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.2
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Response\Attribute;

use Attribute;

/**
 * ### Replaces an HTTP response header
 *
 * Declares an HTTP response header value that replaces all existing values associated with the same header name.
 *
 * When the header does not exist, the declared value is added to the response header collection.
 *
 * Multiple instances may be declared on the same controller class or action method.
 *
 * <code>
 * #[ReplaceHeader(
 *     new \FireHub\Adapter\HTTP\Header\Name('X-Frame-Options'),
 *     new \FireHub\Adapter\HTTP\Header\Value('DENY')
 * )]
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class ReplaceHeader extends Header {}