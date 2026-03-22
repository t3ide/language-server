<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer;

use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

final class SimpleMiddlewareRequestHandler implements RequestHandlerInterface
{
    /**
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(
        private readonly array $middlewares,
        private readonly RequestHandlerInterface $requestHandler
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $handler = array_reduce(
            array_reverse($this->middlewares),
            fn(RequestHandlerInterface $next, MiddlewareInterface $middleWare) => new class ($middleWare, $next) implements RequestHandlerInterface {
                public function __construct(
                    private readonly MiddlewareInterface $middleWare,
                    private readonly RequestHandlerInterface $next
                ) {
                }
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return $this->middleWare->process($request, $this->next);
                }
            },
            $this->requestHandler
        );

        return $handler->handle($request);
    }
}
