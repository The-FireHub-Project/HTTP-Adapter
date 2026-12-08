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

use FireHub\Core\Meta\Enum\Media\MediaType;
use FireHub\Adapter\HTTP\Header\Name;
use FireHub\Adapter\HTTP\Response;
use FireHub\Adapter\HTTP\Response\Encoder\Exception\InvalidMinimumSizeException;
use FireHub\Runtime;

/**
 * ### HTTP response compression policy
 *
 * Determines whether response compression is permitted and preferred.
 *
 * Protocol restrictions are evaluated independently of compression preferences.
 *
 * Compression preferences can be overridden when identity content coding is unacceptable.
 *
 * This component does not encode response bodies or perform content negotiation.
 *
 * <code>
 * $policy = new Policy(minimum_size: 1024);
 *
 * $policy->allows($response);
 * $policy->prefers($response);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Policy {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param non-negative-int $minimum_size [optional] <p>
     * Minimum preferred response body size for compression in bytes.
     *
     * A value of 0 disables the minimum size preference.
     * </p>
     * @param list<non-empty-string> $media_types [optional] <p>
     * Additional media types preferred for compression.
     *
     * Media type names must be supplied in lowercase without parameters.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Encoder\Exception\InvalidMinimumSizeException If the minimum size is
     * negative.
     *
     * @return void
     */
    public function __construct (
        private int $minimum_size = 1024,
        private array $media_types = [
            MediaType::APPLICATION_JAVASCRIPT->value,
            MediaType::APPLICATION_JSON->value,
            MediaType::APPLICATION_XML->value,
            MediaType::APPLICATION_WASM->value
        ]
    ) {

        if ($minimum_size < 0)
            throw new InvalidMinimumSizeException;

    }

    /**
     * ### Checks if response compression is permitted
     *
     * Evaluates response characteristics that prevent automatic compression.
     *
     * Compression preferences and encoder availability are not considered.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::isIdentity() To check for identity content coding.
     * @uses \FireHub\Adapter\HTTP\Response\Status\Standard::isInformational() To check for informational responses.
     * @uses \FireHub\Adapter\HTTP\Response\Status\Standard::isSuccess() To check for successful responses.
     * @uses \FireHub\Runtime\Arr\Inspection::inArray() To check for non-successful responses.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response to evaluate.
     * </p>
     *
     * @return bool True if response compression is permitted, false otherwise.
     */
    public function allows (Response $response):bool {

        if ($response->body() === null)
            return false;

        $headers = $response->headers();

        if ($headers->getContentEncoding() !== null)
            return false;

        if ($headers->has(new Name('Content-Range')))
            return false;

        $status = $response->status()->code();

        return $status >= 200
            && !Runtime\Arr\Inspection::inArray([204, 205, 206, 304], $status);

    }

    /**
     * ### Checks if response compression is preferred
     *
     * Evaluates response compression restrictions, body size, and media type preferences.
     *
     * An unknown body size does not prevent compression from being preferred.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Policy::allows() To check if compression is permitted.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Policy::prefersMediaType() To evaluate the response media type.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response to evaluate.
     * </p>
     *
     * @return bool True if response compression is preferred, false otherwise.
     */
    public function prefers (Response $response):bool {

        if (!$this->allows($response))
            return false;

        $size = $response->body()?->size();

        if ($size !== null && $size < $this->minimum_size)
            return false;

        $content_type = $response->headers()->getContentType();

        if ($content_type === null)
            return false;

        return $this->prefersMediaType($content_type->content()->value());

    }

    /**
     * ### Checks if compression is preferred for a media type
     *
     * Text media types and structured JSON and XML media types are preferred automatically.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the media type.
     * @uses \FireHub\Runtime\Str\SB\Search::startsWith() To check for text media types.
     * @uses \FireHub\Runtime\Str\SB\Search::endsWith() To check for JSON and XML media types.
     * @uses \FireHub\Runtime\Arr\Inspection::inArray() To check for additional media types.
     *
     * @param string $media_type <p>
     * Media type without parameters.
     * </p>
     *
     * @return bool True if compression is preferred for the media type, false otherwise.
     */
    private function prefersMediaType (string $media_type):bool {

        $media_type = Runtime\Str\SB\Casing::toLower($media_type);

        return Runtime\Str\SB\Search::startsWith('text/', $media_type)
            || Runtime\Str\SB\Search::endsWith('+json', $media_type)
            || Runtime\Str\SB\Search::endsWith('+xml', $media_type)
            || Runtime\Arr\Inspection::inArray($this->media_types, $media_type);

    }

}