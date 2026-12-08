<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.1
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Header\Coding;

use FireHub\Core\Meta\Enum\Compression\Format;

/**
 * ### Known HTTP Content Codings
 *
 * Defines the supported HTTP content coding tokens.
 *
 * Content codings describe transformations applied to a representation, such as compression.
 *
 * The wildcard used by Accept-Encoding is not a content coding and is therefore not included in this enumeration.
 * @since 1.0.0
 */
enum Content:string {


    /* * ============================================================
     * Compression
     * ============================================================ */

    /**
     * ### Gzip compression
     * @since 1.0.0
     */
    case GZIP = 'gzip';

    /**
     * ### Deflate compression
     * @since 1.0.0
     */
    case DEFLATE = 'deflate';

    /**
     * ### Brotli compression
     * @since 1.0.0
     */
    case BR = 'br';

    /**
     * ### Z-standard compression
     * @since 1.0.0
     */
    case ZSTD = 'zstd';

    /**
     * ### Compress coding
     *
     * Legacy LZW-based compression.
     * @since 1.0.0
     */
    case COMPRESS = 'compress';


    /* * ============================================================
     * Identity
     * ============================================================ */

    /**
     * ### Identity coding
     *
     * Indicates that no content coding is applied.
     * @since 1.0.0
     */
    case IDENTITY = 'identity';

    /**
     * ### Resolves HTTP content coding from a compression format
     *
     * Returns the HTTP content coding corresponding to the supplied compression format.
     *
     * Raw DEFLATE does not have a corresponding standard HTTP content coding.
     * @since 1.0.0
     *
     * @param \FireHub\Core\Meta\Enum\Compression\Format $format <p>
     * Compression format to resolve.
     * </p>
     *
     * @return null|self Corresponding HTTP content coding, or null if no corresponding coding exists.
     */
    public static function fromCompressionFormat (Format $format):?self {

        return match ($format) {
            Format::GZIP => self::GZIP,
            Format::ZLIB => self::DEFLATE,
            Format::DEFLATE => null,
            Format::BROTLI => self::BR,
            Format::ZSTANDARD => self::ZSTD
        };

    }

    /**
     * ### Resolves the corresponding compression format
     *
     * Returns the compression format associated with this HTTP content coding.
     *
     * Content codings without a corresponding compression format in the Core compression catalog return null.
     * @since 1.0.0
     *
     * @return null|\FireHub\Core\Meta\Enum\Compression\Format Corresponding compression format, or null if none exists.
     */
    public function compressionFormat ():?Format {

        return match ($this) {
            self::GZIP => Format::GZIP,
            self::DEFLATE => Format::ZLIB,
            self::BR => Format::BROTLI,
            self::ZSTD => Format::ZSTANDARD,
            self::COMPRESS, self::IDENTITY => null
        };

    }

}