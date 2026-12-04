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

namespace FireHub\Adapter\HTTP\Body;

use FireHub\Adapter\HTTP\Body;
use FireHub\Adapter\HTTP\Header\Coding\Content\Value;

/**
 * ### HTTP body encoder contract
 *
 * Defines a mechanism for transforming HTTP message bodies using a specific content coding.
 *
 * Implementations may support materialized bodies, stream-backed bodies, or both.
 *
 * Encoders are responsible exclusively for body transformation and do not perform content negotiation, modify HTTP
 * headers, determine compression policies, or emit HTTP responses.
 *
 * The identity content coding does not require an encoder because it represents the absence of a content coding
 * transformation.
 * @since 1.0.0
 */
interface Encoder {

    /**
     * ### Gets the implemented content coding
     *
     * Returns the content coding corresponding to the transformation performed by this encoder.
     *
     * The returned content coding must not represent identity.
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Header\Coding\Content\Value Implemented HTTP content coding.
     */
    public function encoding ():Value;

    /**
     * ### Determines whether the encoder is available
     *
     * Checks whether the underlying encoding implementation and its required dependencies are available in the
     * current execution environment.
     *
     * This operation does not inspect or transform an HTTP message body.
     * @since 1.0.0
     *
     * @return bool True if the encoder is available, false otherwise.
     */
    public function isAvailable ():bool;

    /**
     * ### Determines whether the supplied body is supported
     *
     * Determines whether the HTTP message body is compatible with the encoding capabilities of this implementation.
     *
     * This operation must not consume, modify, or transform the supplied body.
     *
     * Body compatibility does not guarantee encoder availability.
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Body $body <p>
     * HTTP message body to evaluate.
     * </p>
     *
     * @return bool True if the supplied body is supported, false otherwise.
     */
    public function supports (Body $body):bool;

    /**
     * ### Encodes an HTTP message body
     *
     * Transforms the supplied HTTP message body using the content coding implemented by this encoder.
     *
     * The returned body may use a different underlying storage mechanism from the supplied body.
     *
     * Encoding a stream-backed body may advance the position of its underlying stream.
     *
     * Implementations must not silently return unencoded content when an encoding operation fails.
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Body $body <p>
     * HTTP message body to encode.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Body Encoded HTTP message body.
     */
    public function encode (Body $body):Body;

}