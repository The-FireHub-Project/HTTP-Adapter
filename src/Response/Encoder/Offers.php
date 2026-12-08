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

namespace FireHub\Adapter\HTTP\Response\Encoder;

use FireHub\Adapter\HTTP\Response;
use FireHub\Adapter\HTTP\Body\Encoder\Registry;
use FireHub\Adapter\HTTP\Header\Coding\ {
    Content\Value, Content
};

/**
 * ### HTTP response encoding offers
 *
 * Determines available content codings for an unencoded HTTP response.
 *
 * Content codings are ordered according to the response compression policy.
 *
 * Compression preferences affect the server preference order without excluding otherwise supported content codings.
 *
 * This component does not evaluate client preferences or encode response bodies.
 * @since 1.0.0
 */
final readonly class Offers {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Body\Encoder\Registry $registry <p>
     * Registry containing HTTP body encoders.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Encoder\Policy $policy [optional] <p>
     * Response compression policy.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Registry $registry,
        private Policy $policy = new Policy
    ) {}

    /**
     * ### Creates content coding offers for an unencoded response
     *
     * Identity content coding is always included for an unencoded response.
     *
     * When compression is preferred, supported compression codings precede identity.
     *
     * Otherwise, identity precedes supported compression codings.
     *
     * Already encoded responses are excluded from automatic encoding offers.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Policy::allows() To evaluate compression restrictions.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Policy::prefers() To evaluate compression preferences.
     * @uses \FireHub\Adapter\HTTP\Body\Encoder\Registry::supportedEncodings() To retrieve supported content codings.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * HTTP response for which content coding offers are created.
     * </p>
     *
     * @return list<\FireHub\Adapter\HTTP\Header\Coding\Content\Value> Available HTTP content codings.
     */
    public function create (Response $response):array {

        if ($response->headers()->getContentEncoding() !== null)
            return [];

        $identity = new Value(Content::IDENTITY);

        $body = $response->body();

        if ($body === null || !$this->policy->allows($response))
            return [$identity];

        $encodings = $this->registry->supportedEncodings($body);

        return $this->policy->prefers($response)
            ? [...$encodings, $identity]
            : [$identity, ...$encodings];

    }

}