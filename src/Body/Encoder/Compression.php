<?php declare(strict_types=1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package HTTP-Adapter
 */

namespace FireHub\Adapter\HTTP\Body\Encoder;

use FireHub\Core\Boundary\Compression\Compressor;
use FireHub\Adapter\HTTP\ {
    Body\Encoder, Body\Materializable, Body\Str,
    Body
};
use FireHub\Adapter\HTTP\Header\Coding\ {
    Content\Value, Content
};
use FireHub\Adapter\HTTP\Body\Encoder\Exception\ {
    EncoderUnavailableException, EncodingException, UnsupportedBodyException, UnsupportedCompressionFormatException
};
use FireHub\Runtime\Exception\CompressionException;

/**
 * ### HTTP body compression encoder
 *
 * Encodes HTTP message bodies using a compatible compression algorithm.
 *
 * The HTTP content coding is determined by the compression format provided by the compressor.
 *
 * Only materializable HTTP bodies are supported.
 *
 * This encoder does not modify HTTP headers or perform content negotiation.
 *
 * <code>
 * $encoder = new Compression(new Gzip(level: 6));
 *
 * $encoded = $encoder->encode(new Str('Hello FireHub!'));
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Compression implements Encoder {

    /**
     * ### HTTP content coding
     * @since 1.0.0
     */
    private Value $encoding;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\Compression\Compressor::format() To determine the compression format.
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content::fromCompressionFormat() To resolve the HTTP content coding.
     *
     * @param \FireHub\Core\Boundary\Compression\Compressor $compressor <p>
     * Compressor used to encode HTTP message bodies.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\UnsupportedCompressionFormatException If the compression
     * format is not compatible with HTTP content encoding.
     *
     * @return void
     */
    public function __construct (
        private Compressor $compressor
    ) {

        $format = $compressor->format();

        $coding = Content::fromCompressionFormat($format)
            ?? throw new UnsupportedCompressionFormatException(
                context: [
                    'format' => $format->value
                ]
            );

        $this->encoding = new Value($coding);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    public function encoding ():Value {

        return $this->encoding;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\Compression\Compressor::canCompress() To check compression availability.
     */
    public function isAvailable ():bool {

        return $this->compressor->canCompress();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @phpstan-assert-if-true \FireHub\Adapter\HTTP\Body\Materializable $body
     */
    public function supports (Body $body):bool {

        return $body instanceof Materializable;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Compression::isAvailable() To check encoder availability.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Compression::supports() To check body compatibility.
     * @uses \FireHub\Adapter\HTTP\Body\Materializable::contents() To retrieve the body contents.
     * @uses \FireHub\Core\Boundary\Compression\Compressor::compress() To compress the body contents.
     *
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\UnsupportedBodyException If the body is not materializable.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncodingException If body compression fails.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderUnavailableException If the encoder is unavailable.
     */
    public function encode (Body $body):Body {

        if (!$this->isAvailable())
            throw new EncoderUnavailableException;

        if (!$this->supports($body))
            throw new UnsupportedBodyException;

        try {

            return new Str($this->compressor->compress($body->contents()));

        } catch (CompressionException $error) {

            throw new EncodingException(
                previous: $error
            );

        }

    }

}