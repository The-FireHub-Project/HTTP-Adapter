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

use FireHub\Adapter\HTTP\Response\ {
    Attribute as ResponseAttribute, Status as ResponseStatus
};
use Attribute;

/**
 * ### HTTP response status attribute
 *
 * Declares the HTTP status associated with a controller class or action method.
 *
 * When declared at the controller class level, the status represents the default HTTP response status for its actions.
 *
 * An action method may override the controller-level status by declaring its own status attribute.
 *
 * This attribute provides declarative response metadata without directly creating or modifying an HTTP response.
 *
 * <code>
 * $attribute = new Status(
 *     \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED
 * );
 * </code>
 *
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Status implements ResponseAttribute {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Status $status <p>
     * Declared HTTP response status.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private ResponseStatus $status
    ) {}

    /**
     * ### Returns the declared HTTP response status
     *
     * <code>
     * $attribute = new Status(
     *     \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED
     * );
     *
     * $attribute->status(); // Standard::CREATED
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Status Declared HTTP response status.
     */
    public function status ():ResponseStatus {

        return $this->status;

    }

}