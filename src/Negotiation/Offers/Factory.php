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
    Coding\Content\Value as Encoding, Content\Type, Language\Tag
};
use FireHub\Adapter\HTTP\Negotiation\ {
    Metadata, Offers, Representation
};
use FireHub\Runtime;

/**
 * ### HTTP representation offers factory
 *
 * Creates available server representations from declarative content negotiation metadata.
 *
 * Resolves undeclared negotiation dimensions using supplied media type defaults, a language-neutral representation,
 * and identity content coding.
 *
 * Declared content codings are filtered according to their effective availability.
 *
 * Representation combinations preserve the original server declaration order across media types, languages, and
 * content codings.
 *
 * This factory does not evaluate client preferences or perform content negotiation.
 *
 * <code>
 * $factory = new Factory;
 *
 * $offers = $factory->create(
 *     new Metadata(
 *         media_types: [Type::parse('application/json')],
 *         encodings: [Encoding::parse('gzip'), Encoding::parse('identity')]
 *     ),
 *     available_encodings: [Encoding::parse('gzip')]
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
     * Undeclared content codings default to identity coding.
     *
     * Explicitly declared content codings are never supplemented with additional content codings.
     *
     * <code>
     * $factory = new Factory;
     *
     * $offers = $factory->create(
     *     new Metadata(
     *         media_types: [
     *             Type::parse('text/html'),
     *             Type::parse('application/json')
     *         ],
     *         languages: [
     *             new Tag('en-US'),
     *             new Tag('hr-HR')
     *         ],
     *         encodings: [
     *             Encoding::parse('gzip'),
     *             Encoding::parse('identity')
     *         ]
     *     ),
     *     available_encodings: [Encoding::parse('gzip')]
     * );
     *
     * $offers->count(); // 8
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
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Negotiation\Offers Available server representation offers.
     */
    public function create (Metadata $metadata, array $default_media_types = [], array $available_encodings = []):Offers {

        $media_types = $this->resolveMediaTypes($metadata, $default_media_types);

        if ($media_types === [])
            return Offers::empty();

        $encodings = $this->resolveEncodings($metadata, $available_encodings);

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
     * @return non-empty-list<null|\FireHub\Adapter\HTTP\Header\Language\Tag> Available response languages.
     */
    private function resolveLanguages (Metadata $metadata):array {

        /** @var non-empty-list<null|\FireHub\Adapter\HTTP\Header\Language\Tag> */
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
     * @uses \FireHub\Adapter\HTTP\Header\Coding\Content\Value::parse() To create identity coding.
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
            return [Encoding::parse('identity')];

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
     * Content-coding names are compared case-insensitively.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize content coding names.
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

        $name = Runtime\Str\SB\Casing::toLower($encoding->value());

        if ($name === 'identity')
            return true;

        foreach ($available_encodings as $available_encoding)
            if ($name === Runtime\Str\SB\Casing::toLower($available_encoding->value()))
                return true;

        return false;

    }

}