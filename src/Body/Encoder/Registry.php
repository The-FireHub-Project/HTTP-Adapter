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

namespace FireHub\Adapter\HTTP\Body\Encoder;

use FireHub\Adapter\HTTP\ {
    Body\Encoder, Body
};
use FireHub\Adapter\HTTP\Header\Coding\ {
    Content\Value, Content
};
use FireHub\Adapter\HTTP\Body\Encoder\Exception\ {
    DuplicateEncoderException, EncoderNotFoundException, InvalidEncoderException
};
use FireHub\Runtime;
use Countable;

/**
 * ### HTTP body encoder registry
 *
 * Maintains an immutable collection of HTTP body encoders indexed by their content codings.
 *
 * Each content coding can have only one registered encoder.
 *
 * Registered encoders are not required to be available at registration time.
 *
 * Content-coding comparisons are case-insensitive.
 *
 * <code>
 * $registry = new Registry(
 *     new Compression(new Gzip(level: 6)),
 *     new Compression(new Zlib(level: 6))
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Registry implements Countable {

    /**
     * ### Registered HTTP body encoders
     * @since 1.0.0
     *
     * @var array<non-empty-string, \FireHub\Adapter\HTTP\Body\Encoder>
     */
    private array $encoders;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::encoding() To retrieve the encoder content coding.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::key() To normalize the content coding.
     *
     * @param \FireHub\Adapter\HTTP\Body\Encoder ...$encoders <p>
     * HTTP body encoders to register.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\InvalidEncoderException If an encoder uses identity coding.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\DuplicateEncoderException If an encoder is already registered
     * for the same content coding.
     *
     * @return void
     */
    public function __construct (Encoder ...$encoders) {

        $registered = [];

        foreach ($encoders as $encoder) {

            $key = $this->key($encoder->encoding());

            if ($key === '')
                throw new InvalidEncoderException(
                    'Encoder content coding cannot be empty.',
                    context: [
                        'encoding' => $key
                    ]
                );

            if ($key === Content::IDENTITY->value)
                throw new InvalidEncoderException(
                    'Identity coding is not allowed.',
                    context: [
                        'encoding' => $key
                    ]
                );

            if (isset($registered[$key]))
                throw new DuplicateEncoderException(
                    context: [
                        'encoding' => $key
                    ]
                );

            $registered[$key] = $encoder;

        }

        $this->encoders = $registered;

    }

    /**
     * ### Creates an empty encoder registry
     * @since 1.0.0
     *
     * @return self Empty encoder registry.
     */
    public static function empty ():self {

        return new self;

    }

    /**
     * ### Checks if the encoder registry is empty
     * @since 1.0.0
     *
     * @return bool True if no encoders are registered, false otherwise.
     */
    public function isEmpty ():bool {

        return $this->encoders === [];

    }

    /**
     * ### Returns the number of registered encoders
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Inspection::count() To retrieve the number of registered encoders.
     *
     * @return non-negative-int Number of registered encoders.
     */
    public function count ():int {

        return Runtime\Arr\Inspection::count($this->encoders);

    }

    /**
     * ### Checks if an encoder is registered
     *
     * Encoder availability is not considered.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::key() To normalize the content coding.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding to check.
     * </p>
     *
     * @return bool True if an encoder is registered, false otherwise.
     */
    public function has (Value $encoding):bool {

        return isset($this->encoders[$this->key($encoding)]);

    }

    /**
     * ### Retrieves a registered encoder
     *
     * Encoder availability is not considered.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::find() To find the registered encoder.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding associated with the encoder.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderNotFoundException If no encoder is registered.
     *
     * @return \FireHub\Adapter\HTTP\Body\Encoder Registered HTTP body encoder.
     */
    public function get (Value $encoding):Encoder {

        return $this->find($encoding)
            ?? throw new EncoderNotFoundException(
                context: [
                    'encoding' => $encoding->value()
                ]
            );

    }

    /**
     * ### Finds a registered encoder
     *
     * Encoder availability is not considered.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::key() To normalize the content coding.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding associated with the encoder.
     * </p>
     *
     * @return null|\FireHub\Adapter\HTTP\Body\Encoder Registered encoder, or null if none exists.
     */
    public function find (Value $encoding):?Encoder {

        return $this->encoders[$this->key($encoding)] ?? null;

    }

    /**
     * ### Returns all registered encoders
     *
     * Encoders are returned in their original registration order.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Access::values() To retrieve the registered encoders as a list.
     *
     * @return list<\FireHub\Adapter\HTTP\Body\Encoder> Registered HTTP body encoders.
     */
    public function all ():array {

        return Runtime\Arr\Access::values($this->encoders);

    }

    /**
     * ### Returns all available encoders
     *
     * Encoder availability is evaluated at the time of the call.
     *
     * Encoders are returned in their original registration order.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::isAvailable() To check encoder availability.
     *
     * @return list<\FireHub\Adapter\HTTP\Body\Encoder> Available HTTP body encoders.
     */
    public function available ():array {

        $available = [];

        foreach ($this->encoders as $encoder)
            if ($encoder->isAvailable())
                $available[] = $encoder;

        return $available;

    }

    /**
     * ### Returns all available HTTP content codings
     *
     * Content codings are returned in their original encoder registration order.
     *
     * Identity coding is not included because it does not require an encoder.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::available() To retrieve available encoders.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::encoding() To retrieve encoder content codings.
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Available HTTP content codings.
     */
    public function availableEncodings ():array {

        $encodings = [];

        foreach ($this->available() as $encoder)
            $encodings[] = $encoder->encoding();

        return $encodings;

    }

    /**
     * ### Returns available HTTP content codings supported by a body
     *
     * Evaluates encoder availability and compatibility with the supplied HTTP body.
     *
     * Content codings are returned in their original encoder registration order.
     *
     * Identity coding is not included because it does not require an encoder.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::available() To retrieve available encoders.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::supports() To evaluate body compatibility.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder::encoding() To retrieve encoder content codings.
     *
     * @param \FireHub\Adapter\HTTP\Body $body <p>
     * HTTP body to evaluate.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Supported HTTP content codings.
     */
    public function supportedEncodings (Body $body):array {

        $encodings = [];

        foreach ($this->available() as $encoder)
            if ($encoder->supports($body))
                $encodings[] = $encoder->encoding();

        return $encodings;

    }

    /**
     * ### Normalizes an HTTP content coding for registry lookup
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the content coding.
     *
     * @param \FireHub\Adapter\HTTP\Header\Coding\Content\Value $encoding <p>
     * HTTP content coding to normalize.
     * </p>
     *
     * @return lowercase-string Normalized HTTP content coding.
     */
    private function key (Value $encoding):string {

        return Runtime\Str\SB\Casing::toLower($encoding->value());

    }

}