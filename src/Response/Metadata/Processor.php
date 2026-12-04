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

namespace FireHub\Adapter\HTTP\Response\Metadata;

use FireHub\Adapter\HTTP\Response;
use FireHub\Adapter\HTTP\Response\Attribute\ {
    AddHeader, Cache, ContentDisposition, ContentLanguage, ContentType, HeaderOperation, RemoveHeader, ReplaceHeader
};
use FireHub\Adapter\HTTP\Response\ {
    Headers, Metadata
};
use FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException;

/**
 * ### Processes declarative HTTP response metadata
 *
 * Applies compiled response metadata to an existing HTTP response while preserving its concrete type and body.
 *
 * A configured response status replaces the original response status, while header operations are applied
 * sequentially in their compilation order.
 *
 * The original response remains unchanged.
 *
 * Representation metadata is not processed because it is intended for content negotiation.
 *
 * The processor does not discover attributes, compile metadata, perform content negotiation, or validate
 * the resulting HTTP response.
 *
 * <code>
 * $processor = new Processor;
 *
 * $response = $processor->process(
 *     $response,
 *     $metadata
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Processor {

    /**
     * ### Applies compiled metadata to an HTTP response
     *
     * Replaces the response status when explicitly configured and executes all configured header operations in their
     * original order.
     *
     * Returns the original response when neither its status nor its header collection has changed.
     *
     * <code>
     * $metadata = new Metadata(
     *     status: Standard::CREATED,
     *     header_operations: [
     *         new Cache(new Control(new NoStore))
     *     ]
     * );
     *
     * $response = $processor->process($response, $metadata);
     * </code>
     *
     * @since 1.0.0
     *
     * @template TResponse of \FireHub\Adapter\HTTP\Response
     *
     * @uses \FireHub\Adapter\HTTP\Response\Metadata\Processor::applyHeaderOperation() To apply header operations.
     * @uses \FireHub\Adapter\HTTP\Response::withMetadata() To create the modified response.
     *
     * @param TResponse $response <p>
     * Original HTTP response.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Metadata $metadata <p>
     * Compiled response metadata.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If an unsupported
     * response header operation is encountered.
     *
     * @return TResponse Processed HTTP response.
     */
    public function process (Response $response, Metadata $metadata):Response {

        $status = $metadata->status() ?? $response->status();

        $headers = $response->headers();

        foreach ($metadata->headerOperations() as $operation)
            $headers = $this->applyHeaderOperation($headers, $operation);

        if ($status === $response->status() && $headers === $response->headers())
            return $response;

        return $response->withMetadata($status, $headers);

    }

    /**
     * ### Applies an individual response header operation
     *
     * Specialized header operations replace the corresponding HTTP header through the typed header API.
     *
     * Generic header operations append, replace, or remove header values according to their declared behavior.
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Headers $headers <p>
     * Current response header collection.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Attribute\HeaderOperation $operation <p>
     * Response header operation to apply.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If the header
     * operation is not supported.
     *
     * @return \FireHub\Adapter\HTTP\Response\Headers Modified response header collection.
     */
    private function applyHeaderOperation (Headers $headers, HeaderOperation $operation):Headers {

        return match (true) {
            $operation instanceof AddHeader => $headers->add(
                $operation->name(),
                $operation->value()
            ),
            $operation instanceof Cache => $headers->withCacheControl(
                $operation->control()
            ),
            $operation instanceof ContentDisposition => $headers->withContentDisposition(
                $operation->disposition()
            ),
            $operation instanceof ContentLanguage => $headers->withContentLanguage(
                $operation->language()
            ),
            $operation instanceof ContentType => $headers->withContentType(
                $operation->contentType()
            ),
            $operation instanceof RemoveHeader => $headers->without(
                $operation->name()
            ),
            $operation instanceof ReplaceHeader => $headers->with(
                $operation->name(),
                $operation->value()
            ),
            default => throw new UnsupportedAttributeException(
                context: [
                    'attribute' => $operation::class
                ]
            )
        };

    }

}