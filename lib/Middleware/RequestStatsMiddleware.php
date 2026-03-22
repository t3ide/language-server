<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Middleware;

use T3IDE\LanguageServer\Core\Server\ServerStats;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

/**
 * Counts processed requests and notifications for observability.
 */
final class RequestStatsMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ServerStats $stats)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->stats->incrementRequestCount();
        return $handler->handle($request);
    }
}
