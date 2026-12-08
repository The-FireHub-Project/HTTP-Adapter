<?php declare(strict_types = 1);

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

namespace FireHub\Adapter\HTTP\Response\Encoder;

use FireHub\Adapter\HTTP\Header\ {
    Accept\Encoding as AcceptEncoding, Accept\Matcher\Encoding as EncodingMatcher,
    Coding\Content\Value,
    Content\Encoding as ContentEncoding,
    Name, Vary
};
use FireHub\Adapter\HTTP\ {
    Response\Encoder, Response
};
use FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException;

/**
 * ### HTTP response encoding processor
 *
 * Coordinates HTTP response content encoding negotiation and transformation.
 *
 * Responses without a representation are preserved without content encoding negotiation.
 *
 * Already encoded responses are evaluated against client preferences without applying additional content codings.
 *
 * Unencoded responses are transformed according to the negotiated content coding.
 *
 * This component does not emit responses or translate negotiation exceptions into HTTP error responses.
 * @since 1.0.0
 */
final readonly class Processor {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Encoder\Negotiator $negotiator <p>
     * Response content encoding negotiator.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Encoder $encoder <p>
     * HTTP response content encoder.
     * </p>
     * @param \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding $matcher [optional] <p>
     * Content encoding matcher used to evaluate already encoded responses.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Negotiator $negotiator,
        private Encoder $encoder,
        private EncodingMatcher $matcher = new EncodingMatcher
    ) {}

    /**
     * ### Processes HTTP response content encoding
     *
     * Negotiates and applies an acceptable content coding to an HTTP response representation.
     *
     * Previously encoded responses are validated against client preferences and explicitly allowed content codings
     * without applying additional encoding.
     *
     * Responses without an applicable representation are returned unchanged.
     *
     * Responses subject to content coding negotiation include the Accept-Encoding Vary dependency, regardless of
     * whether the selected content coding is identity or a compression format.
     * @since 1.0.0
     *
     * @template TResponse of \FireHub\Adapter\HTTP\Response
     *
     * @uses self::hasRepresentation() To determine whether content coding negotiation is applicable.
     * @uses self::assertAcceptable() To validate existing response content codings.
     * @uses self::applyVary() To apply content coding negotiation dependencies.
     * @uses \FireHub\Adapter\HTTP\Response\Headers::getContentEncoding() To retrieve existing content codings.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Negotiator::negotiate() To select an acceptable content coding.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder::encode() To apply the selected content coding.
     *
     * @param TResponse $response <p>
     * HTTP response to process.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $accept [optional] <p>
     * Client content coding preferences, or null when the Accept-Encoding header is absent.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $allowed [optional] <p>
     * Explicitly allowed content codings.
     *
     * An empty collection imposes no additional content coding restrictions.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException If no acceptable content coding exists.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderNotFoundException If no encoder is registered.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderUnavailableException If the encoder is unavailable.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\UnsupportedBodyException If the body is unsupported.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncodingException If body encoding fails.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldNameException If a header name is invalid.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If a header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return TResponse Processed HTTP response.
     */
    public function process (
        Response $response,
        ?AcceptEncoding $accept = null,
        array $allowed = []
    ):Response {

        if (!$this->hasRepresentation($response))
            return $response;

        $existing = $response->headers()->getContentEncoding();

        if ($existing !== null) {

            $this->assertAcceptable($existing, $accept, $allowed);

            return $this->applyVary($response);

        }

        $encoding = $this->negotiator->negotiate(
            $response,
            $accept,
            $allowed
        );

        return $this->applyVary(
            $this->encoder->encode($response, $encoding)
        );

    }

    /**
     * ### Determines whether a response has a processable representation
     *
     * Informational responses and responses with statuses that prohibit content are excluded from automatic
     * content encoding processing.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response::body() To retrieve the response body.
     * @uses \FireHub\Adapter\HTTP\Response::status() To retrieve the response status.
     * @uses \FireHub\Adapter\HTTP\Response\Status::code() To retrieve the response status code.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response to evaluate.
     * </p>
     *
     * @return bool True if the response has a processable representation, false otherwise.
     */
    private function hasRepresentation (Response $response):bool {

        if ($response->body() === null)
            return false;

        $status = $response->status()->code();

        return $status >= 200
            && $status !== 204
            && $status !== 205
            && $status !== 304;

    }

    /**
     * ### Asserts that existing content codings are acceptable
     *
     * Each applied content coding must be acceptable, according to the client content coding preferences and
     * explicitly permitted server content codings.
     *
     * Existing content codings do not require registered body encoders because no additional transformation
     * is performed.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Content\Encoding::all() To retrieve applied content codings.
     * @uses \FireHub\Adapter\HTTP\Header\Accept\Matcher\Encoding::match() To evaluate client preferences.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preference::isAcceptable() To evaluate content coding acceptability.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Processor::isAllowed() To evaluate server restrictions.
     *
     * @param \FireHub\Adapter\HTTP\Header\Content\Encoding $existing <p>
     * Existing response content codings.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $accept <p>
     * Client content coding preferences.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $allowed <p>
     * Explicitly permitted server content codings.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException If an existing content coding
     * is unacceptable.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If a preference is invalid.
     *
     * @return void
     */
    private function assertAcceptable (ContentEncoding $existing, ?AcceptEncoding $accept, array $allowed):void {

        foreach ($existing->all() as $item) {

            $encoding = $item->content();

            if (!$encoding instanceof Value)
                throw new NotAcceptableException;

            if (!$this->isAllowed($encoding, $allowed))
                throw new NotAcceptableException;

            $preference = $this->matcher->match($encoding, $accept);

            if ($preference === null || !$preference->isAcceptable())
                throw new NotAcceptableException;

        }

    }

    /**
     * ### Determines whether a content coding is explicitly permitted
     *
     * An empty restriction list permits all content codings.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::content() To compare canonical content codings.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Content coding to evaluate.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $allowed <p>
     * Explicitly permitted server content codings.
     * </p>
     *
     * @return bool True if the content coding is permitted, false otherwise.
     */
    private function isAllowed (Value $encoding, array $allowed):bool {

        if ($allowed === [])
            return true;

        foreach ($allowed as $candidate)
            if ($candidate->content() === $encoding->content())
                return true;

        return false;

    }

    /**
     * ### Applies content coding negotiation dependencies to an HTTP response
     *
     * Adds the Accept-Encoding request header field to the existing Vary header.
     *
     * Existing Vary field names are preserved, duplicate names are removed, and wildcard semantics are respected.
     *
     * The concrete HTTP response type is preserved.
     * @since 1.0.0
     *
     * @template TResponse of \FireHub\Adapter\HTTP\Response
     *
     * @uses \FireHub\Adapter\HTTP\Response::headers() To retrieve response headers.
     * @uses \FireHub\Adapter\HTTP\Response\Headers::addVary() To merge Vary header fields.
     * @uses \FireHub\Adapter\HTTP\Response::withHeaders() To update response headers.
     *
     * @param TResponse $response <p>
     * HTTP response subject to content coding negotiation.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldNameException If the header name is invalid.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return TResponse Updated HTTP response.
     */
    private function applyVary (Response $response):Response {

        return $response->withHeaders(
            $response->headers()->addVary(
                new Vary(new Name('Accept-Encoding'))
            )
        );

    }

}