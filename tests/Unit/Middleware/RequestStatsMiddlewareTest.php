<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Middleware;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Server\ServerStats;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\Middleware\RequestStatsMiddleware;

final class RequestStatsMiddlewareTest extends TestCase
{
    public function testIncrementsRequestCountBeforeDelegating(): void
    {
        $stats = new ServerStats();
        $middleware = new RequestStatsMiddleware($stats);
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn(new NullResponse());

        $middleware->process($request, $handler);
        self::assertSame(1, $stats->requestCount());
    }
}
