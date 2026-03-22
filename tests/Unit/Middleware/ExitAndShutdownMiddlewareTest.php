<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Middleware;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\Middleware\ExitAndShutdown;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

final class ExitAndShutdownMiddlewareTest extends TestCase
{
    public function testShutdownRequestForcesInitializedAttribute(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new RequestMessage(1, RequestMethods::SHUTDOWN_REQUEST, null));
        $request->expects(self::once())
            ->method('withAttribute')
            ->with('initialized', true)
            ->willReturn($request);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn(new NullResponse());

        $response = (new ExitAndShutdown())->process($request, $handler);

        self::assertInstanceOf(NullResponse::class, $response);
    }

    public function testExitNotificationForcesInitializedAttribute(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new NotificationMessage(NotificationMethods::EXIT_NOTIFICATION, null));
        $request->expects(self::once())
            ->method('withAttribute')
            ->with('initialized', true)
            ->willReturn($request);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn(new NullResponse());

        $response = (new ExitAndShutdown())->process($request, $handler);

        self::assertInstanceOf(NullResponse::class, $response);
    }

    public function testRegularRequestIsPassedThroughUnchanged(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new RequestMessage(1, 'textDocument/hover', null));
        $request->expects(self::never())->method('withAttribute');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn(new NullResponse());

        $response = (new ExitAndShutdown())->process($request, $handler);

        self::assertInstanceOf(NullResponse::class, $response);
    }
}
