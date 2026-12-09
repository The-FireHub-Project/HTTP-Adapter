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

use FireHub\Core\Boundary\Routing\MatchResult;
use FireHub\Adapter\HTTP\Middleware\Pipeline;
use FireHub\Adapter\HTTP\ {
    Controller, ExecutionContext, Response
};
use FireHub\Adapter\HTTP\Response\ {
    Encoder\Processor as EncodingProcessor, Metadata\Processor as MetadataProcessor, Resolver\Chain,
    Status\Standard as ResponseStatus, Headers, Resolver
};
use FireHub\Adapter\HTTP\Negotiation\ {
    Metadata as NegotiationMetadata, Offers\Factory, Negotiator, Phase, Preferences, Selection
};
use FireHub\Adapter\HTTP\Header\ {
    Name, Vary
};
use FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException;
use FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException;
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
     * @param \FireHub\Adapter\HTTP\Negotiation\Negotiator $negotiator [optional] <p>
     * HTTP representation negotiator.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Offers\Factory $offers [optional] <p>
     * Factory responsible for creating available HTTP representations.
     * </p>
     * @param null|\FireHub\Adapter\HTTP\Response\Encoder\Processor $encoding_processor [optional] <p>
     * Processor responsible for negotiating and applying response content codings.
     *
     * A null value disables internal response content encoding processing.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private Resolver $resolver = new Chain,
        private MetadataProcessor $processor = new MetadataProcessor,
        private Negotiator $negotiator = new Negotiator,
        private Factory $offers = new Factory,
        private ?EncodingProcessor $encoding_processor = null
    ) {}

    /**
     * ### Dispatches a matched HTTP route
     *
     * Executes the matched route handler through its configured middleware pipeline.
     *
     * The resulting HTTP response is processed for content encoding after the middleware pipeline has completed,
     * provided that internal content encoding processing is enabled.
     *
     * Unsuccessful content negotiation is handled by its corresponding execution phase.
     *
     * Internal execution, configuration, and encoding failures are propagated to the surrounding execution layer.
     * @since 1.0.0
     *
     * @uses self::execute() To execute and resolve the route handler.
     * @uses self::encode() To process final response content encoding.
     * @uses \FireHub\Core\Boundary\Routing\MatchResult() To retrieve the matched route.
     * @uses \FireHub\Adapter\HTTP\Router\Route::middleware() To retrieve route middleware.
     * @uses \FireHub\Adapter\HTTP\Middleware\Pipeline::handle() To execute the middleware pipeline.
     *
     * @param \FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException If the route handler is invalid.
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If resolution fails.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NoAvailableRepresentationException If none are available.
     *
     * @return \FireHub\Adapter\HTTP\Response Processed HTTP response.
     */
    public function dispatch (MatchResult $match, ExecutionContext $context):Response {

        $middleware = $match->route()->middleware();

        if ($middleware === []) {

            $response = $this->execute($match, $context);

        } else {

            $pipeline = new Pipeline(
                fn (ExecutionContext $context):Response => $this->execute(
                    $match,
                    $context
                ),
                ...$middleware
            );

            $response = $pipeline->handle($context);

        }

        return $this->encode($response, $match, $context);

    }

    /**
     * ### Negotiates the response representation before controller execution
     *
     * Negotiation is performed only when the route explicitly declares available media types.
     *
     * Routes without media type declarations defer representation selection to response resolution.
     *
     * Content coding negotiation is deferred until the final HTTP response is available.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Router\Route::responseMetadata() To retrieve route response metadata.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasMediaTypes() To detect media type declarations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Preferences::fromHeaders() To retrieve client preferences.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Offers\Factory::create() To create server representations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Negotiator::negotiateOrFail() To select a representation.
     *
     * @param \FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NoAvailableRepresentationException If no server
     * representations are available.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NotAcceptableException If no acceptable representation exists.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidPreferenceException If a preference is invalid.
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\InvalidSelectionException If a selection is invalid.
     *
     * @return null|\FireHub\Adapter\HTTP\Negotiation\Selection Selected representation, or null if not negotiated.
     */
    private function negotiate (MatchResult $match, ExecutionContext $context):?Selection {

        $metadata = $match->route()->responseMetadata()->negotiation();

        if (!$metadata->hasMediaTypes())
            return null;

        $preferences = Preferences::fromHeaders(
            $context->request()->headers()
        );

        $offers = $this->offers->create(
            $metadata,
            phase: Phase::EARLY
        );

        return $this->negotiator->negotiateOrFail(
            $preferences,
            $offers,
            Phase::EARLY
        );

    }

    /**
     * ### Executes a matched HTTP route action
     *
     * Negotiates the response representation before controller execution when the route declares media types.
     *
     * Unsuccessful early content negotiation produces a Not Acceptable response without executing the route handler.
     *
     * The selected representation is made available through the action context and forwarded to the response resolver.
     *
     * Explicit HTTP responses bypass declarative response metadata processing.
     *
     * Other action results are resolved and processed according to the route response metadata.
     *
     * Early content negotiation dependencies are included in both successful and unsuccessful responses.
     * @since 1.0.0
     *
     * @uses self::negotiate() To select an early response representation.
     * @uses self::negotiationVary() To determine early content negotiation dependencies.
     * @uses self::notAcceptable() To create an unsuccessful negotiation response.
     * @uses self::invoke() To invoke the route handler.
     * @uses self::applyNegotiationVary() To apply early content negotiation dependencies.
     * @uses \FireHub\Adapter\HTTP\Response\Resolver::resolve() To resolve the action result.
     * @uses \FireHub\Adapter\HTTP\Response\Metadata\Processor::process() To apply response metadata.
     *
     * @param \FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Negotiation\Exception\NoAvailableRepresentationException If none are available.
     * @throws \FireHub\Adapter\HTTP\Response\Resolver\Exception\UnsupportedResultException If resolution fails.
     * @throws \FireHub\Adapter\HTTP\Response\Metadata\Exception\UnsupportedAttributeException If metadata is unsupported.
     * @throws \FireHub\Adapter\HTTP\Router\Exception\InvalidRouteHandlerException If the controller handler is invalid.
     *
     * @return \FireHub\Adapter\HTTP\Response Resulting HTTP response.
     */
    private function execute (MatchResult $match, ExecutionContext $context):Response {

        $metadata = $match->route()->responseMetadata();

        try {

            $selection = $this->negotiate($match, $context);

        } catch (NotAcceptableException) {

            return $this->notAcceptable(
                $this->negotiationVary($metadata->negotiation())
            );

        }

        $action_context = new ActionContext(
            $context,
            $match,
            $selection
        );

        $result = $this->invoke(
            $match,
            $context,
            $action_context
        );

        $response = $result instanceof Response
            ? $result
            : $this->processor->process(
                $this->resolver->resolve($result, $context, $selection),
                $metadata
            );

        return $this->applyNegotiationVary(
            $response,
            $metadata->negotiation()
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
     * @uses \FireHub\Core\Boundary\Routing\MatchResult() To retrieve the matched route.
     * @uses \FireHub\Core\Boundary\Routing\MatchResult::parameters() To retrieve the route parameters.
     * @uses \FireHub\Adapter\HTTP\Router\Route::handler() To retrieve the route handler.
     * @uses \FireHub\Adapter\HTTP\ExecutionContext::scope() To retrieve the current dependency injection scope.
     * @uses \FireHub\Runtime\DataIs::string() To determine whether the route handler is a controller class.
     * @uses \FireHub\Runtime\DataIs::callable() To determine whether the resolved controller action is callable.
     * @uses \FireHub\Container\Scope::get() To resolve the controller instance.
     * @uses \FireHub\Container\Scope::invoke() To invoke the resolved controller action.
     *
     * @param \FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> $match <p>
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
    private function invoke (MatchResult $match, ExecutionContext $context, ActionContext $action_context):mixed {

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

    /**
     * ### Processes final HTTP response content encoding
     *
     * Negotiates and applies an acceptable content coding to the final HTTP response according to client preferences
     * and explicitly declared route content codings.
     *
     * Unsuccessful content coding negotiation produces a Not Acceptable response while preserving existing Vary
     * dependencies and adding the Accept-Encoding dependency.
     *
     * Returns the original response when internal content encoding processing is disabled.
     * @since 1.0.0
     *
     * @uses self::notAcceptable() To create an unsuccessful negotiation response.
     * @uses \FireHub\Adapter\HTTP\ExecutionContext::request() To retrieve the HTTP request.
     * @uses \FireHub\Adapter\HTTP\Request\Headers::getAcceptEncoding() To retrieve client content coding preferences.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::encodings() To retrieve declared content codings.
     * @uses \FireHub\Adapter\HTTP\Response\Encoder\Processor::process() To process response content encoding.
     * @uses \FireHub\Adapter\HTTP\Response\Headers::getVary() To retrieve existing Vary dependencies.
     * @uses \FireHub\Adapter\HTTP\Header\Vary::add() To add the content coding negotiation dependency.
     *
     * @param \FireHub\Adapter\HTTP\Response $response <p>
     * Final HTTP response.
     * </p>
     * @param \FireHub\Core\Boundary\Routing\MatchResult<\FireHub\Adapter\HTTP\Router\Route> $match <p>
     * Matched HTTP route.
     * </p>
     * @param \FireHub\Adapter\HTTP\ExecutionContext $context <p>
     * Current HTTP execution context.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderNotFoundException If no encoder is registered.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncoderUnavailableException If the encoder is unavailable.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\UnsupportedBodyException If the body is unsupported.
     * @throws \FireHub\Adapter\HTTP\Body\Encoder\Exception\EncodingException If body encoding fails.
     *
     * @return \FireHub\Adapter\HTTP\Response Processed HTTP response.
     */
    private function encode (Response $response, MatchResult $match, ExecutionContext $context):Response {

        if ($this->encoding_processor === null)
            return $response;

        try {

            return $this->encoding_processor->process(
                $response,
                $context->request()->headers()->getAcceptEncoding(),
                $match->route()->responseMetadata()->negotiation()->encodings()
            );

        } catch (NotAcceptableException) {

            $vary = $response->headers()->getVary() ?? new Vary;

            return $this->notAcceptable(
                $vary->add(new Name('Accept-Encoding'))
            );

        }

    }

    /**
     * ### Determines the request header fields influencing early content negotiation
     *
     * Media type negotiation depends on the Accept request header.
     *
     * Language negotiation depends on the Accept-Language request header when available languages are explicitly
     * declared.
     *
     * Routes without declared media types do not participate in early content negotiation.
     *
     * Content coding negotiation is handled separately during final response encoding.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasMediaTypes() To detect media type declarations.
     * @uses \FireHub\Adapter\HTTP\Negotiation\Metadata::hasLanguages() To detect language declarations.
     *
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     *
     * @return \FireHub\Adapter\HTTP\Header\Vary Request header fields influencing early content negotiation.
     */
    private function negotiationVary (NegotiationMetadata $metadata):Vary {

        if (!$metadata->hasMediaTypes())
            return new Vary;

        $names = [new Name('Accept')];

        if ($metadata->hasLanguages())
            $names[] = new Name('Accept-Language');

        return new Vary(...$names);

    }

    /**
     * ### Applies early content negotiation dependencies to an HTTP response
     *
     * Merges request header fields influencing early content negotiation with the existing Vary header.
     *
     * Returns the original response when no early content negotiation dependencies exist.
     *
     * The concrete HTTP response type is preserved.
     * @since 1.0.0
     *
     * @template TResponse of \FireHub\Adapter\HTTP\Response
     *
     * @uses self::negotiationVary() To determine request header dependencies.
     * @uses \FireHub\Adapter\HTTP\Header\Vary::isEmpty() To detect an empty dependency collection.
     * @uses \FireHub\Adapter\HTTP\Response::headers() To retrieve response headers.
     * @uses \FireHub\Adapter\HTTP\Response\Headers::addVary() To merge Vary header fields.
     * @uses \FireHub\Adapter\HTTP\Response::withHeaders() To update response headers.
     *
     * @param TResponse $response <p>
     * HTTP response to update.
     * </p>
     * @param \FireHub\Adapter\HTTP\Negotiation\Metadata $metadata <p>
     * Declarative content negotiation metadata.
     * </p>
     *
     * @return TResponse Updated HTTP response.
     */
    private function applyNegotiationVary (Response $response, NegotiationMetadata $metadata):Response {

        $vary = $this->negotiationVary($metadata);

        if ($vary->isEmpty())
            return $response;

        return $response->withHeaders(
            $response->headers()->addVary($vary)
        );

    }

    /**
     * ### Creates an HTTP Not Acceptable response
     *
     * Creates a response without a body when no acceptable representation can be selected.
     *
     * The supplied Vary dependencies identify the request header fields that may influence representation selection.
     *
     * An empty Vary collection does not produce a Vary header.
     * @since 1.0.0
     *
     * @uses \FireHub\Adapter\HTTP\Response\Headers::empty() To create an empty response header collection.
     * @uses \FireHub\Adapter\HTTP\Response\Headers::withVary() To apply content negotiation dependencies.
     *
     * @param \FireHub\Adapter\HTTP\Header\Vary $vary <p>
     * Request header fields influencing representation selection.
     * </p>
     *
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldNameException If the header name is invalid.
     * @throws \FireHub\Adapter\HTTP\Header\Exception\InvalidFieldValueException If the header value is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Adapter\HTTP\Response Not Acceptable response.
     */
    private function notAcceptable (Vary $vary):Response {

        return new Response(
            ResponseStatus::NOT_ACCEPTABLE,
            headers: Headers::empty()->withVary($vary)
        );

    }

}