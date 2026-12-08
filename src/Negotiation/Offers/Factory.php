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

namespace FireHub\Adapter\HTTP\Negotiation\Offers;

use FireHub\Adapter\HTTP\Header\ {
    Coding\Content, Coding\Content\Value as Encoding
};
use FireHub\Adapter\HTTP\Negotiation\ {
    Metadata, Offers, Phase, Representation
};

/**
 * ### HTTP representation offers factory
 *
 * Creates available server representations from declarative content negotiation metadata.
 *
 * The generated representation combinations depend on the selected negotiation phase.
 *
 * Early negotiation generates media type and language combinations while deferring content coding resolution.
 *
 * Complete negotiation generates media type, language, and available content coding combinations.
 *
 * Undeclared negotiation dimensions are resolved using supplied media type defaults, a language-neutral
 * representation, and identity content coding.
 *
 * Representation combinations preserve the original server declaration order across evaluated dimensions.
 *
 * This factory does not evaluate client preferences or perform content negotiation.
 *
 * <code>
 * $factory = new Factory;
 *
 * $offers = $factory->create(
 *     new Metadata(
 *         media_types: [Type::parse('application/json')]
 *     ),
 *     phase: Phase::EARLY
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Factory {

    /**
     * ### Creates available server representation offers
     *
     * Explicitly declared media types take precedence over supplied default media types.
     *
     * When no media types are declared or supplied, an empty representation collection is returned.
     *
     * Undeclared languages produce language-neutral representations.
     *
     * During early negotiation, content-coding declarations and encoder availability are not evaluated.
     *
     * During complete negotiation, undeclared content codings default to identity coding, while explicitly
     * declared content codings are filtered according to their availability.
     *
     * Explicitly declared content codings are never supplemented with additional content codings during
     * complete negotiation.
     *
     * <code>
     * $factory = new Factory;
     *
     * $metadata = new Metadata(
     *     media_types: [
     *         Type::parse('text/html'),
     *         Type::parse('application/json')
     *     ],
     *     languages: [
     *         new Tag('en-US'),
     *         new Tag('hr-HR')
     *     ],
     *     encodings: [
     *         new Encoding(Content::GZIP),
     *         new Encoding(Content::IDENTITY)
     *     ]
     * );
     *
     * $factory->create(
     *     $metadata,
     *     phase: Phase::EARLY
     * )->count(); // 4
     *
     * $factory->create(
     *     $metadata,
     *     available_encodings: [new Encoding(Content::GZIP)]
     * )->count(); // 8
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers\Factory::resolveMediaTypes() To resolve available media types.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers\Factory::resolveLanguages() To resolve available languages.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers\Factory::resolveEncodings() To resolve available content codings.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers::empty() To create empty representation offers.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Content\Type> $default_media_types [optional] <p>
     * Default media types used when no explicit media types are declared.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $available_encodings [optional] <p>
     * Content codings supported by the current execution environment.
     *
     * Ignored during early negotiation.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Phase $phase [optional] <p>
     * Negotiation phase determining which representation combinations are generated.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Offers Available server representation offers.
     */
    public function create (Metadata $metadata, array $default_media_types = [], array $available_encodings = [], Phase $phase = Phase::COMPLETE):Offers {

        $media_types = $this->resolveMediaTypes($metadata, $default_media_types);

        if ($media_types === [])
            return Offers::empty();

        $encodings = $phase === Phase::EARLY
            ? [null]
            : $this->resolveEncodings($metadata, $available_encodings);

        if ($encodings === [])
            return Offers::empty();

        $languages = $this->resolveLanguages($metadata);
        $representations = [];

        foreach ($media_types as $media_type)
            foreach ($languages as $language)
                foreach ($encodings as $encoding)
                    $representations[] = new Representation(
                        $media_type,
                        $language,
                        $encoding
                    );

        return new Offers(...$representations);

    }

    /**
     * ### Resolves available response media types
     *
     * Explicit media type declarations take precedence over supplied default media types.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasMediaTypes() To determine explicit declarations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::mediaTypes() To retrieve declared media types.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Content\Type> $default_media_types <p>
     * Default response media types.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Content\Type> Available response media types.
     */
    private function resolveMediaTypes (Metadata $metadata, array $default_media_types):array {

        return $metadata->hasMediaTypes()
            ? $metadata->mediaTypes()
            : $default_media_types;

    }

    /**
     * ### Resolves available response languages
     *
     * When no languages are explicitly declared, a language-neutral representation is used.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasLanguages() To determine explicit declarations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::languages() To retrieve declared languages.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     *
     * @return array{null}|list<\FireHub\Adapter\HTTP\Header\Language\Tag> Available response languages.
     */
    private function resolveLanguages (Metadata $metadata):array {

        /** @var array{null}|list<\FireHub\Adapter\HTTP\Header\Language\Tag> */
        return $metadata->hasLanguages()
            ? $metadata->languages()
            : [null];

    }

    /**
     * ### Resolves available response content codings
     *
     * When no content codings are explicitly declared, identity coding is used.
     *
     * Explicitly declared content codings are filtered according to their effective availability.
     *
     * Identity coding does not require an available encoder.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasEncodings() To determine explicit declarations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::encodings() To retrieve declared content codings.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers\Factory::isEncodingAvailable() To determine coding availability.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $available_encodings <p>
     * Content codings supported by the current execution environment.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Available response content codings.
     */
    private function resolveEncodings (Metadata $metadata, array $available_encodings):array {

        if (!$metadata->hasEncodings())
            return [new Encoding(Content::IDENTITY)];

        $encodings = [];

        foreach ($metadata->encodings() as $encoding)
            if ($this->isEncodingAvailable($encoding, $available_encodings))
                $encodings[] = $encoding;

        return $encodings;

    }

    /**
     * ### Determines whether a content coding is available
     *
     * Identity coding is always available because it does not require a content coding transformation.
     *
     * Other content codings must be explicitly supported by the current execution environment.
     *
     * Content codings are compared using their canonical enum values.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::content() To retrieve canonical content codings.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * Declared response content coding.
     * </p>
     * @param list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> $available_encodings <p>
     * Content codings supported by the current execution environment.
     * </p>
     *
     * @return bool True if the content coding is available, false otherwise.
     */
    private function isEncodingAvailable (Encoding $encoding, array $available_encodings):bool {

        $content = $encoding->content();

        if ($content === Content::IDENTITY)
            return true;

        foreach ($available_encodings as $available_encoding)
            if ($content === $available_encoding->content())
                return true;

        return false;

    }

}