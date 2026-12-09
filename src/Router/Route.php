<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.4
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Router;

use FireHub\Core\Boundary\Routing\NamedRoute;
use FireHub\Adapter\HTTP\Request\Method;
use FireHub\Adapter\HTTP\Response\Metadata;
use FireHub\Adapter\HTTP\Router\Pattern\Compiler;
use FireHub\Routing\Pattern\Segmented;
use FireHub\Routing\Route\Name;
use FireHub\Runtime;
use Closure;

/**
 * ### Represents an HTTP route definition
 *
 * Associates an HTTP request method and a validated route pattern with a handler responsible for producing an HTTP
 * response.
 *
 * The original HTTP route pattern is compiled into a transport-independent routing representation during route
 * construction.
 *
 * HTTP routes preserve transport-specific metadata, middleware, and request method information independently of
 * the underlying routing engine.
 *
 * <code>
 * $route = new Route(
 *     Standard::GET,
 *     new Pattern('/users'),
 *     UserController::class,
 *     response_metadata: new Metadata(
 *         content_language: \FireHub\Adapter\HTTP\Header\Content\Language::parse('en-US')
 *     )
 * );
 *
 * $route->method();
 * $route->pattern();
 * $route->httpPattern();
 * $route->handler();
 * </code>
 *
 * @since 1.0.0
 *
 * @implements \FireHub\Core\Boundary\Routing\NamedRoute<\FireHub\Routing\Pattern\Segmented>
 *
 * @phpstan-type RouteHandler (
 *     Closure(\FireHub\Adapter\HTTP\Router\ActionContext):mixed
 *     | class-string<\FireHub\Adapter\HTTP\Controller>
 *     | array{class-string<\FireHub\Adapter\HTTP\Controller>, non-empty-string}
 * )
 */
final readonly class Route implements NamedRoute {

    /**
     * ### Compiled routing pattern
     * @since 1.0.0
     */
    private Segmented $compiled_pattern;

    /**
     * ### Route parameter constraints
     * @since 1.0.0
     *
     * @var array<non-empty-string, \FireHub\Core\Boundary\Routing\Constraint<scalar>>
     */
    private array $constraints;

    /**
     * ### Route middleware
     * @since 1.0.0
     *
     * @var list<class-string<\FireHub\Adapter\HTTP\Middleware>>
     */
    private array $middleware;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Pattern\Compiler::compile() To compile the HTTP route pattern.
     * @uses \FireHub\Runtime\Arr\Access::values() To preserve middleware insertion order.
     *
     * @param \FireHub\Adapter\HTTP\Request\Method $method <p>
     * HTTP request method.
     * </p>
     * @param \FireHub\Adapter\HTTP\Router\Pattern $pattern <p>
     * Validated HTTP route pattern.
     * </p>
     * @param RouteHandler $handler <p>
     * Route handler.
     * </p>
     * @param null|\FireHub\Routing\Route\Name $name <p>
     * Route name.
     * </p>
     * @param array<non-empty-string, \FireHub\Core\Boundary\Routing\Constraint<scalar>> $constraints <p>
     * Route parameter constraints.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Metadata $response_metadata <p>
     * Compiled response metadata associated with the route.
     * </p>
     * @param class-string<\FireHub\Adapter\HTTP\Middleware> ...$middleware <p>
     * Route middleware class references in execution order.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteConstraintException If a constraint references an
     * undefined route parameter.
     *
     * @return void
     */
    public function __construct (
        private Method $method,
        private Pattern $pattern,
        private Closure|string|array $handler,
        private ?Name $name = null,
        array $constraints = [],
        private Metadata $response_metadata = new Metadata,
        string ...$middleware
    ) {

        $this->constraints = $constraints;

        $this->compiled_pattern = new Compiler()->compile(
            $pattern,
            $constraints
        );

        $this->middleware = Runtime\Arr\Access::values($middleware);

    }

    /**
     * ### Gets the HTTP request method
     *
     * <code>
     * $route->method();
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
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @return \FireHub\Routing\Pattern\Segmented Compiled routing pattern.
     */
    public function pattern ():Segmented {

        return $this->compiled_pattern;

    }

    /**
     * ### Gets the original HTTP route pattern
     *
     * Returns the validated HTTP route pattern from which the transport-independent routing representation was
     * compiled.
     *
     * <code>
     * $route->httpPattern()->value();
     *
     * // '/users'
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Router\Pattern Original HTTP route pattern.
     */
    public function httpPattern ():Pattern {

        return $this->pattern;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    public function handler ():Closure|string|array {

        return $this->handler;

    }

    /**
     * ### Gets the route name
     *
     * Returns the route name when configured, or null for unnamed routes.
     *
     * <code>
     * $name = $route->name();
     *
     * if ($name !== null)
     *     echo $name->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @return null|\FireHub\Routing\Route\Name Route name.
     */
    public function name ():?Name {

        return $this->name;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    public function isNamed ():bool {

        return $this->name !== null;

    }

    /**
     * @inheritDoc
     *
     * <code>
     * $route->signature();
     *
     * // 'GET:segmented:L5:users'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Request\Method::value() To retrieve the HTTP request method.
     * @uses \FireHub\Routing\Pattern\Segmented::signature() To retrieve the structural pattern signature.
     */
    public function signature ():string {

        return $this->method->value().':'.$this->compiled_pattern->signature();

    }

    /**
     * ### Gets route parameter constraints
     *
     * Returns the constraints originally associated with the HTTP route parameters.
     * @since 1.0.0
     *
     * @return array<non-empty-string, \FireHub\Core\Boundary\Routing\Constraint<scalar>> Parameter constraints.
     */
    public function constraints ():array {

        return $this->constraints;

    }

    /**
     * ### Gets the compiled response metadata
     *
     * Returns the immutable response metadata associated with this route.
     *
     * Routes without explicitly declared response metadata contain an empty metadata object.
     *
     * <code>
     * $metadata = $route->responseMetadata();
     *
     * $metadata->status();
     * $metadata->produces();
     * $metadata->isEmpty();
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Adapter\HTTP\Response\Metadata Compiled response metadata.
     */
    public function responseMetadata ():Metadata {

        return $this->response_metadata;

    }

    /**
     * ### Gets route middleware
     *
     * Returns middleware class references associated with this route in execution order.
     *
     * <code>
     * $middleware = $route->middleware();
     *
     * // [AuthenticationMiddleware::class, AuthorizationMiddleware::class]
     * </code>
     *
     * @since 1.0.0
     *
     * @return list<class-string<\FireHub\Adapter\HTTP\Middleware>> Route middleware class references.
     */
    public function middleware ():array {

        return $this->middleware;

    }

}