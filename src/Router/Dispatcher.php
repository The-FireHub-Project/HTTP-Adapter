<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package Adapter\HTTP
 */

namespace FireHub\Adapter\HTTP\Router;

use FireHub\Adapter\HTTP\Middleware\Pipeline;
use FireHub\Adapter\HTTP\ {
    Controller, ExecutionContext, Response
};
use FireHub\Adapter\HTTP\Response\ {
    Metadata\Processor, Resolver\Chain, Resolver
};
use FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException;
use FireHub\Runtime;
use Closure;

/**
 * ### Dispatches matched HTTP routes
 *
 * Executes the handler associated with a matched HTTP route and delegates its returned value to the configured
 * response resolver.
 *
 * Closure handlers are invoked directly.
 *
 * Controller handlers are resolved through the current HTTP execution dependency injection scope.
 *
 * Action results are converted into HTTP responses before being returned through the route middleware pipeline.
 *
 * The dispatcher does not perform route matching, HTTP method validation, response serialization, or HTTP response
 * emission directly.
 *
 * <code>
 * $dispatcher = new Dispatcher(
 *     new Chain($view_resolver),
 *     new Processor
 * );
 *
 * $response = $dispatcher->dispatch(
 *     $match,
 *     $context
 * );
 * </code>
 *
 * @since 1.0.0
 *
 * @since 1.0.0
 */
final readonly class Dispatcher {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Adapter\HTTP\Response\Resolver $resolver [optional] <p>
     * Response resolver responsible for converting route action results into HTTP responses.
     * </p>
     * @param \FireHub\Adapter\HTTP\Response\Metadata\Processor $processor [optional] <p>
     * Response metadata processor responsible for applying declarative response configuration.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Resolver $resolver = new Chain,
        private Processor $processor = new Processor
    ) {}

    /**
     * ### Dispatches a matched HTTP route
     *
     * Executes the matched route handler through its configured middleware pipeline.
     *
     * The route action result is resolved into an HTTP response before being returned through the middleware pipeline.
     *
     * <code>
     * $response = $dispatcher->dispatch(
     *     $match,
     *     $context
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::execute() To execute and resolve the route handler.
     * @uses \FireHub\Adapter\HTTP\Router\RouteMatch::route() To retrieve the matched route.
     * @uses \FireHub\Adapter\HTTP\Router\Route::middleware() To retrieve the route middleware.
     * @uses \FireHub\Adapter\HTTP\Middleware\Pipeline::handle() To execute the middleware pipeline.
     *
     * @param \FireHub\Adapter\HTTP\Router\RouteMatch $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException If the resolved controller or its
     * action is invalid.
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If the returned action
     * result is not supported by the configured response resolver.
     *
     * @return \FireHub\Adapter\HTTP\Response Resolved HTTP response.
     */
    public function dispatch (RouteMatch $match, ExecutionContext $context):Response {

        $middleware = $match->route()->middleware();

        if ($middleware === [])
            return $this->execute($match, $context);

        $pipeline = new Pipeline(
            fn (ExecutionContext $context):Response => $this->execute(
                $match,
                $context
            ),
            ...$middleware
        );

        return $pipeline->handle($context);

    }

    /**
     * ### Executes a matched route action
     *
     * Creates the route action context and invokes the matched route handler.
     *
     * Explicit HTTP responses are returned without applying declarative response metadata, preserving the response
     * configuration provided by the route handler.
     *
     * Other supported action results are resolved into HTTP responses and processed using the compiled response
     * metadata associated with the matched route.
     *
     * The resulting response is returned to the surrounding middleware pipeline.
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Dispatcher::invoke() To invoke the route handler.
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::resolve() To resolve the route action result.
     * @uses \FireHub\Adapter\HTTP\Router\Route::responseMetadata() To retrieve compiled response metadata.
     * @uses \FireHub\Adapter\HTTP\Response\Metadata\Processor::process() To apply response metadata.
     *
     * @param \FireHub\Adapter\HTTP\Router\RouteMatch $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If the route action
     * result cannot be resolved.
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If an unsupported
     * response header operation is encountered.
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException If the resolved controller is
     * invalid, its action is not callable, or a route parameter conflicts with a reserved argument.
     *
     * @return \FireHub\Adapter\HTTP\Response Resulting HTTP response.
     */
    private function execute (RouteMatch $match, ExecutionContext $context):Response {

        $action_context = new ActionContext($context, $match);

        $result = $this->invoke($match, $context, $action_context);

        if ($result instanceof Response)
            return $result;

        return $this->processor->process(
            $this->resolver->resolve($result, $context),
            $match->route()->responseMetadata()
        );

    }

    /**
     * ### Invokes a matched route handler
     *
     * Closure handlers are invoked directly with the route action execution context.
     *
     * Controller handlers are resolved through the current dependency injection scope and invoked with the matched
     * route parameters and the route action execution context.
     *
     * The returned value is not required to be an HTTP response.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\RouteMatch::route() To retrieve the matched route.
     * @uses \FireHub\Adapter\HTTP\Router\RouteMatch::parameters() To retrieve the route parameters.
     * @uses \FireHub\Adapter\HTTP\Router\Route::handler() To retrieve the route handler.
     * @uses \FireHub\Adapter\HTTP\ExecutionContext::scope() To retrieve the current dependency injection scope.
     * @uses \FireHub\Runtime\DataIs::string() To determine whether the route handler is a controller class.
     * @uses \FireHub\Runtime\DataIs::callable() To determine whether the resolved controller action is callable.
     * @uses \FireHub\Container\Scope::get() To resolve the controller instance.
     * @uses \FireHub\Container\Scope::invoke() To invoke the resolved controller action.
     *
     * @param \FireHub\Adapter\HTTP\Router\RouteMatch $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     * @param \FireHub\Adapter\HTTP\Router\ActionContext $action_context <p>
     * Current route action execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException If the resolved controller is
     * invalid, its action is not callable, or a route parameter conflicts with a reserved argument.
     *
     * @return mixed Returned route action value.
     */
    private function invoke (RouteMatch $match, ExecutionContext $context, ActionContext $action_context):mixed {

        $handler = $match->route()->handler();

        if ($handler instanceof Closure)
            return $handler($action_context);

        if (Runtime\DataIs::string($handler)) {

            $class = $handler;
            $method = '__invoke';

        } else {

            /** @var array{class-string<\FireHub\Adapter\HTTP\Controller>, non-empty-string} $handler */
            [$class, $method] = $handler;

        }

        /** @var \FireHub\Container\Scope $scope */
        $scope = $context->scope();

        $controller = $scope->get($class);

        if (!$controller instanceof Controller)
            throw new InvalidRouteHandlerException(
                'The resolved controller must implement the Controller interface.'
            );

        $callable = [$controller, $method];

        if (!Runtime\DataIs::callable($callable))
            throw new InvalidRouteHandlerException(
                "The controller action '$method' is not callable."
            );

        $parameters = $match->parameters();

        if (isset($parameters['context']))
            throw new InvalidRouteHandlerException(
                "Route parameter 'context' conflicts with the reserved action context argument."
            );

        return $scope->invoke(
            $callable,
            [
                'context' => $action_context,
                ...$parameters
            ]
        );

    }

}