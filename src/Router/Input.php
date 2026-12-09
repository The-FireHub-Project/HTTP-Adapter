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

namespace FireHub\Adapter\HTTP\Router;

use FireHub\Core\Boundary\Routing\Input as InputContract;
use FireHub\Adapter\HTTP\Request\Method;
use FireHub\Foundation\Uri\Component\Path;
use FireHub\Runtime;

/**
 * ### Represents an HTTP routing input
 *
 * Encapsulates an HTTP request method and URI path for route candidate selection and pattern matching.
 *
 * The URI path is normalized and segmented during construction while preserving its original representation.
 *
 * HTTP routing inputs are immutable and may be shared between routing storage, matching strategies, and candidate
 * filters during a routing operation.
 *
 * <code>
 * $input = new Input(
 *     Standard::GET,
 *     new Path('/users/123')
 * );
 *
 * $input->method();
 * $input->path();
 * $input->value();
 * $input->segments();
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Input implements InputContract {

    /**
     * ### Normalized URI path
     * @since 1.0.0
     */
    private string $value;

    /**
     * ### Normalized URI path segments
     * @since 1.0.0
     *
     * @var list<string>
     */
    private array $segments;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\Uri\Component\Path::normalized() To normalize the URI path.
     * @uses \FireHub\Runtime\Str\SB\Access::part() To remove the leading slash.
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To split the normalized URI path into segments.
     *
     * @param \FireHub\Adapter\HTTP\Request\Method $method <p>
     * HTTP request method.
     * </p>
     * @param \FireHub\Foundation\Uri\Component\Path<string> $path <p>
     * Original HTTP request URI path.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Method $method,
        private Path $path
    ) {

        $this->value = $path->normalized();

        $this->segments = $this->value === '/'
            ? []
            : Runtime\Str\SB\Delimiter::explode(
                Runtime\Str\SB\Access::part($this->value, 1),
                '/'
            );

    }

    /**
     * ### Gets the HTTP request method
     *
     * <code>
     * $input->method();
     *
     * // Standard::GET
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Request\Method HTTP request method.
     */
    public function method ():Method {

        return $this->method;

    }

    /**
     * ### Gets the original URI path
     *
     * Returns the URI path before routing normalization and segmentation.
     *
     * <code>
     * $input->path()->value();
     *
     * // '/users/123'
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Foundation\Uri\Component\Path<string> Original URI path.
     */
    public function path ():Path {

        return $this->path;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $input->value();
     *
     * // '/users/123'
     * </code>
     *
     * @since 1.0.0
     */
    public function value ():string {

        return $this->value;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $input->segments();
     *
     * // ['users', '123']
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<string> Normalized URI path segments.
     */
    public function segments ():array {

        return $this->segments;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @return true HTTP routing inputs always provide a segmented representation.
     */
    public function isSegmented ():bool {

        return true;

    }

    /**
     * ### Gets the number of URI path segments
     *
     * <code>
     * $input->segmentCount();
     *
     * // 2
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Arr\Inspection::count() To determine the number of URI path segments.
     *
     * @return non-negative-int Number of URI path segments.
     */
    public function segmentCount ():int {

        return Runtime\Arr\Inspection::count($this->segments);

    }

}