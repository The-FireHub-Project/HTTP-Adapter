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

namespace FireHub\Adapter\HTTP\Response;

use FireHub\Adapter\HTTP\Response\Attribute\ {
    AddHeader, RemoveHeader, ReplaceHeader
};
use FireHub\Adapter\HTTP\Header\Cache\Control;
use FireHub\Adapter\HTTP\Header\Content\ {
    Disposition, Language, Type
};

/**
 * ### HTTP response metadata
 *
 * Represents immutable declarative response configuration associated with an HTTP route.
 *
 * Response metadata may originate from controller attributes or programmatic route configuration.
 *
 * Unspecified metadata values do not declare modifications to the corresponding response properties.
 *
 * Header operations preserve their declaration order and are evaluated during response processing.
 *
 * This object does not perform response modification, content negotiation, or response validation.
 *
 * <code>
 * $metadata = new Metadata(
 *     status: \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED,
 *     cache: new Control(
 *         new \FireHub\Adapter\HTTP\Header\Cache\Directive\NoStore()
 *     )
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Metadata {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param null|\FireHub\Adapter\HTTP\Response\Status $status <p>
     * Declared response status.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Content\Type $content_type <p>
     * Declared response content type.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Content\Disposition $content_disposition <p>
     * Declared response content disposition.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Content\Language $content_language <p>
     * Declared response content language.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Header\Cache\Control $cache <p>
     * Declared response cache control configuration.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Media\MediaType> $produces <p>
     * Supported response media types in server preference order.
     * </p>
     * @param list<AddHeader|ReplaceHeader|RemoveHeader> $header_operations <p>
     * Ordered response header operations.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private ?Status $status = null,
        private ?Type $content_type = null,
        private ?Disposition $content_disposition = null,
        private ?Language $content_language = null,
        private ?Control $cache = null,
        private array $produces = [],
        private array $header_operations = []
    ) {}

    /**
     * ### Creates empty response metadata
     *
     * <code>
     * $metadata = Metadata::empty();
     *
     * $metadata->isEmpty(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @return self Empty response metadata.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Returns the declared response status
     *
     * <code>
     * $metadata = new Metadata(
     *     status: \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED
     * );
     *
     * $metadata->status();
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Response\Status Declared response status, or null if unspecified.
     */
    public function status ():?Status {

        return $this->status;

    }

    /**
     * ### Returns the declared response content type
     *
     * <code>
     * $metadata = new Metadata(
     *     content_type: Type::parse('application/json')
     * );
     *
     * $metadata->contentType()?->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Content\Type Declared content type, or null if unspecified.
     */
    public function contentType ():?Type {

        return $this->content_type;

    }

    /**
     * ### Returns the declared response content disposition
     *
     * <code>
     * $metadata = new Metadata(
     *     content_disposition: Disposition::parse('attachment; filename="report.pdf"')
     * );
     *
     * $metadata->contentDisposition()?->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Content\Disposition Declared disposition, or null if unspecified.
     */
    public function contentDisposition ():?Disposition {

        return $this->content_disposition;

    }

    /**
     * ### Returns the declared response content language
     *
     * <code>
     * $metadata = new Metadata(
     *     content_language: Language::parse('en-US')
     * );
     *
     * $metadata->contentLanguage()?->value(); // en-US
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Content\Language Declared content language, or null if unspecified.
     */
    public function contentLanguage ():?Language {

        return $this->content_language;

    }

    /**
     * ### Returns the declared response cache control configuration
     *
     * <code>
     * $metadata = new Metadata(
     *     cache: Control::parse('public, max-age=3600')
     * );
     *
     * $metadata->cache()?->value(); // public, max-age=3600
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Adapter\HTTP\Header\Cache\Control Declared cache control, or null if unspecified.
     */
    public function cache ():?Control {

        return $this->cache;

    }

    /**
     * ### Returns the supported response media types
     *
     * <code>
     * $metadata = new Metadata(
     *     produces: [
     *         MediaType::parse('text/html'),
     *         MediaType::parse('application/json')
     *     ]
     * );
     *
     * $metadata->produces();
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Media\MediaType> Supported response media types.
     */
    public function produces ():array {

        return $this->produces;

    }

    /**
     * ### Returns the ordered response header operations
     *
     * <code>
     * $metadata = new Metadata(
     *     header_operations: [
     *         new ReplaceHeader(
     *             new \FireHub\Adapter\HTTP\Header\Name('X-Application'),
     *             new \FireHub\Adapter\HTTP\Header\Value('FireHub')
     *         )
     *     ]
     * );
     *
     * $metadata->headerOperations();
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<AddHeader|ReplaceHeader|RemoveHeader> Ordered response header operations.
     */
    public function headerOperations ():array {

        return $this->header_operations;

    }

    /**
     * ### Determines whether response metadata is empty
     *
     * <code>
     * Metadata::empty()->isEmpty(); // true
     *
     * new Metadata(
     *     status: \FireHub\Adapter\HTTP\Response\Status\Standard::CREATED
     * )->isEmpty(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @return bool True if no response metadata is declared, otherwise false.
     */
    public function isEmpty ():bool {

        return $this->status === null
            && $this->content_type === null
            && $this->content_disposition === null
            && $this->content_language === null
            && $this->cache === null
            && $this->produces === []
            && $this->header_operations === [];

    }

}