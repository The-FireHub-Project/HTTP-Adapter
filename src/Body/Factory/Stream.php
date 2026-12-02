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

namespace FireHub\Adapter\HTTP\Body\Factory;

use FireHub\Adapter\HTTP\Body\ {
    Factory, Stream as StreamBody
};
use FireHub\Foundation\IO\Stream\Temporary;
use FireHub\Foundation\IO\Stream\Exception\StreamException;
use FireHub\Runtime;
use Throwable;

/**
 * ### Stream-based HTTP body factory
 *
 * Creates HTTP bodies backed by temporary readable streams.
 *
 * Content is initially stored in memory and automatically moved to temporary file storage when the configured
 * memory threshold is exceeded.
 *
 * Each created HTTP body receives an independent stream positioned at the beginning of its content.
 *
 * The supplied content is preserved without modification, serialization, encoding, or escaping.
 *
 * <code>
 * $factory = new Stream;
 *
 * $body = $factory->create('Hello FireHub!');
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Stream implements Factory {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param non-negative-int $memory_threshold [optional] <p>
     * Maximum number of bytes stored in memory before switching to temporary file storage.
     *
     * Defaults to 2 MiB (2,097,152 bytes).
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Stream\Exception\StreamException If the memory threshold is invalid.
     *
     * @return void
     */
    public function __construct (
        private int $memory_threshold = 2097152
    ) {

        if ($this->memory_threshold < 0)
            throw new StreamException(
                'Maximum memory threshold cannot be negative.'
            );

    }

    /**
     * ### Creates a stream-based HTTP body
     *
     * Writes the supplied content into a temporary stream and rewinds it before creating the HTTP body.
     *
     * Partial writes are handled until the entire content has been written.
     *
     * Both textual and binary content are supported, including empty strings.
     *
     * <code>
     * $factory = new Stream;
     *
     * $body = $factory->create('Hello FireHub!');
     *
     * $body->size(); // 14
     * $body->read(5); // 'Hello'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Stream\Temporary::write() To write the supplied content.
     * @uses \FireHub\Foundation\IO\Stream\Temporary::rewind() To reset the stream position.
     * @uses \FireHub\Foundation\IO\Stream\Temporary::close() To release the stream if body creation fails.
     * @uses \FireHub\Runtime\Str\SB\Inspection::length() To determine the content length.
     * @uses \FireHub\Runtime\Str\SB\Access::part() To read the content in chunks.
     *
     * @param string $content <p>
     * Prepared content to be stored within the HTTP body.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Stream\Exception\StreamException If a stream operation fails.
     * @throws \FireHub\Adapter\HTTP\Body\Exception\InvalidStreamBodyException If the created stream is invalid.
     *
     * @return \FireHub\Adapter\HTTP\Body\Stream Created stream-based HTTP body.
     */
    public function create (string $content):StreamBody {

        $stream = new Temporary($this->memory_threshold);

        try {

            $length = Runtime\Str\SB\Inspection::length($content);

            $offset = 0;

            while ($offset < $length) {

                $written = $stream->write(Runtime\Str\SB\Access::part($content, $offset, 8192));

                if ($written <= 0)
                    throw new StreamException(
                        'Unable to write the complete HTTP body content.'
                    );

                $offset += $written;

            }

            $stream->rewind();

            return new StreamBody($stream);

        } catch (Throwable $exception) {

            $stream->close();

            throw $exception;

        }

    }

}