<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.2
 * @package HTTP-Adapter
 */

namespace FireHub\Adapter\HTTP\Response;

use FireHub\Adapter\HTTP\Body\Encoder\Registry;
use FireHub\Adapter\HTTP\Header\ {
    Coding\Content\Value, Coding\Content,
    Content\Encoding,
    Name, Item
};
use FireHub\Adapter\HTTP\Response;
use FireHub\Adapter\HTTP\Response\Encoder\Exception\ {
    AlreadyEncodedException, MissingBodyException
};
use FireHub\Runtime;

/**
 * ### HTTP response content encoder
 *
 * Applies registered HTTP body encoders to response bodies and updates the corresponding response headers.
 *
 * The original response remains unchanged.
 *
 * Identity content coding represents the absence of content encoding.
 *
 * This component does not perform content negotiation or determine whether compression is desirable.
 *
 * <code>
 * $encoder = new Encoder($registry);
 *
 * $encoded = $encoder->encode($response, new Value(Content::GZIP));
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Encoder {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Body\Encoder\Registry $registry <p>
     * Registry containing HTTP body encoders.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Registry $registry
    ) {}

    /**
     * ### Checks if a response supports the requested content coding
     *
     * Evaluates encoder availability and response body compatibility without modifying the response.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Encoder::isIdentity() To check for identity content coding.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::find() To find the corresponding body encoder.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response to evaluate.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Requested HTTP content coding.
     * </p>
     *
     * @return bool True if the response supports the requested content coding, false otherwise.
     */
    public function supports (Response $response, Value $encoding):bool {

        if ($response->headers()->getContentEncoding() !== null)
            return false;

        if ($this->isIdentity($encoding))
            return true;

        $body = $response->body();

        if ($body === null)
            return false;

        $encoder = $this->registry->find($encoding);

        return $encoder !== null
            && $encoder->isAvailable()
            && $encoder->supports($body);

    }

    /**
     * ### Encodes an HTTP response
     *
     * Encodes the response body and updates the corresponding representation headers.
     *
     * The response status and unrelated headers remain unchanged.
     * @since 1.0.0
     *
     * @template TResponse of \FireHub\Adapter\HTTP\Response
     *
     * @uses \FireHub\Adapter\HTTP\Response\Encoder::isIdentity() To check for identity content coding.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::get() To retrieve the corresponding body encoder.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::encode() To encode the response body.
     *
     * @param TResponse $response <p>
     * HTTP response to encode.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding to apply.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Encoder\Exception\AlreadyEncodedException If the response is already
     * encoded.
     * @throws \FireHub\Adapter\HTTP\Response\Encoder\Exception\MissingBodyException If the response has no body.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderNotFoundException If no encoder is registered.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderUnavailableException If the encoder is unavailable.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\UnsupportedBodyException If the body is not supported.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncodingException If body encoding fails.
     *
     * @return TResponse Encoded HTTP response.
     */
    public function encode (Response $response, Value $encoding):Response {

        if ($response->headers()->getContentEncoding() !== null)
            throw new AlreadyEncodedException;

        if ($this->isIdentity($encoding))
            return $response;

        $body = $response->body()
            ?? throw new MissingBodyException;

        $encoded = $this->registry->get($encoding)->encode($body);

        $headers = $response->headers()
            ->withContentEncoding(new Encoding(new Item($encoding)));

        $headers = $headers
            ->without(new Name('Content-Length'))
            ->without(new Name('ETag'))
            ->without(new Name('Content-Digest'))
            ->without(new Name('Repr-Digest'))
            ->without(new Name('Content-MD5'));

        return $response
            ->withBody($encoded)
            ->withHeaders($headers);

    }

    /**
     * ### Checks if the supplied content coding represents identity
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the content coding.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding to evaluate.
     * </p>
     *
     * @return bool True if the content coding represents identity, false otherwise.
     */
    private function isIdentity (Value $encoding):bool {

        return Runtime\Str\SB\Casing::toLower($encoding->value()) === Content::IDENTITY->value;

    }

}