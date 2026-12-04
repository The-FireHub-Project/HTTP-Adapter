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

namespace FireHub\Adapter\HTTP\Negotiation;

use FireHub\Adapter\HTTP\Header\ {
    Accept, Accept\Encoding as AcceptEncoding, Accept\Language as AcceptLanguage
};
use FireHub\Adapter\HTTP\Request\Headers;

/**
 * ### HTTP content negotiation preferences
 *
 * Immutable collection of client preferences used during HTTP content negotiation.
 *
 * Encapsulates media type, language, and content encoding preferences while preserving the distinction between absent
 * and empty preference headers.
 *
 * <code>
 * $preferences = new Preferences(
 *     media_type: Accept::parse('text/html, application/json;q=0.8'),
 *     language: AcceptLanguage::parse('en-US, hr;q=0.5'),
 *     encoding: AcceptEncoding::parse('gzip, br')
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Preferences {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param null|\FireHub\Adapter\HTTP\Header\Accept $media_type [optional] <p>
     * Client media type preferences.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Language $language [optional] <p>
     * Client language preferences.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Accept\Encoding $encoding [optional] <p>
     * Client content encoding preferences.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private ?Accept $media_type = null,
        private ?AcceptLanguage $language = null,
        private ?AcceptEncoding $encoding = null
    ) {}

    /**
     * ### Creates content negotiation preferences from HTTP request headers
     *
     * Extracts the Accept, Accept-Language, and Accept-Encoding headers from the provided request headers.
     *
     * Absent preference headers are preserved as null values.
     *
     * <code>
     * $preferences = Preferences::fromHeaders($request->headers());
     *
     * $preferences->mediaType();
     * $preferences->language();
     * $preferences->encoding();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Request\Headers::getAccept() To retrieve media type preferences.
     * @uses \FireHub\Adapter\HTTP\Request\Headers::getAcceptLanguage() To retrieve language preferences.
     * @uses \FireHub\Adapter\HTTP\Request\Headers::getAcceptEncoding() To retrieve content encoding preferences.
     *
     * @param \FireHub\Adapter\HTTP\Request\Headers $headers <p>
     * HTTP request headers.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If a header value is invalid.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidParameterException If a header parameter is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Client content negotiation preferences.
     */
    public static function fromHeaders (Headers $headers):self {

        return new self(
            $headers->getAccept(),
            $headers->getAcceptLanguage(),
            $headers->getAcceptEncoding()
        );

    }

    /**
     * ### Creates an empty collection of content negotiation preferences
     *
     * All preference headers are considered absent.
     *
     * <code>
     * $preferences = Preferences::empty();
     *
     * $preferences->isEmpty(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Empty content negotiation preferences.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Returns client media type preferences
     *
     * <code>
     * $preferences = new Preferences(
     *     media_type: Accept::parse('application/json')
     * );
     *
     * $preferences->mediaType()?->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Accept Client media type preferences, or null if absent.
     */
    public function mediaType ():?Accept {

        return $this->media_type;

    }

    /**
     * ### Returns client language preferences
     *
     * <code>
     * $preferences = new Preferences(
     *     language: AcceptLanguage::parse('en-US')
     * );
     *
     * $preferences->language()?->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Accept\Language Client language preferences, or null if absent.
     */
    public function language ():?AcceptLanguage {

        return $this->language;

    }

    /**
     * ### Returns client content encoding preferences
     *
     * <code>
     * $preferences = new Preferences(
     *     encoding: AcceptEncoding::parse('gzip')
     * );
     *
     * $preferences->encoding()?->value(); // gzip
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Accept\Encoding Client content encoding preferences, or null
     * if absent.
     */
    public function encoding ():?AcceptEncoding {

        return $this->encoding;

    }

    /**
     * ### Determines whether all preference headers are absent
     *
     * An explicitly present but empty preference header is not considered absent.
     *
     * <code>
     * $preferences = Preferences::empty();
     *
     * $preferences->isEmpty(); // true
     *
     * $preferences = new Preferences(
     *     encoding: new AcceptEncoding
     * );
     *
     * $preferences->isEmpty(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if all preference headers are absent, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->media_type === null
            && $this->language === null
            && $this->encoding === null;

    }

}