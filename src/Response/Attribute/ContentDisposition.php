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

use FireHub\Adapter\HTTP\Header\Content\Disposition;
use FireHub\Adapter\HTTP\Response\Attribute as ResponseAttribute;
use Attribute;

/**
 * ### HTTP response content disposition attribute
 *
 * Declares the content disposition associated with a controller class or action method.
 *
 * The content disposition indicates how the response content should be presented to the recipient, including inline
 * presentation or attachment handling.
 *
 * When declared at the controller class level, the content disposition represents the default disposition for its
 * actions.
 *
 * An action method may override the controller-level disposition by declaring its own content disposition attribute.
 *
 * This attribute provides declarative response metadata without directly modifying an HTTP response, accessing
 * files, or generating response body content.
 *
 * <code>
 * $attribute = new ContentDisposition(
 *     Disposition::parse('attachment; filename="report.pdf"')
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class ContentDisposition implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Disposition $disposition <p>
     * Declared HTTP response content disposition.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Disposition $disposition
    ) {}

    /**
     * ### Returns the declared HTTP response content disposition
     *
     * <code>
     * $attribute = new ContentDisposition(
     *     Disposition::parse('attachment; filename="report.pdf"')
     * );
     *
     * $attribute->disposition()->value(); // attachment; filename="report.pdf"
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Content\Disposition Declared HTTP response content disposition.
     */
    public function disposition ():Disposition {

        return $this->disposition;

    }

}