<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Dispatcher;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcher;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\DispatcherStrategyInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;

class RpcDispatcherTest extends TestCase
{
    private DispatcherStrategyInterface $requestStrategy;
    private DispatcherStrategyInterface $notificationStrategy;
    private RpcDispatcher $dispatcher;

    protected function setUp(): void
    {
        $this->requestStrategy = $this->createMock(DispatcherStrategyInterface::class);
        $this->notificationStrategy = $this->createMock(DispatcherStrategyInterface::class);
        $this->dispatcher = new RpcDispatcher($this->requestStrategy, $this->notificationStrategy);
    }

    public function testAddHandler(): void
    {
        $handler = new class () {
            public function testMethod()
            {
            }
        };

        $result = $this->dispatcher->addHandler($handler);

        self::assertSame($this->dispatcher, $result);
    }

    public function testAddHandlerMethodForRequest(): void
    {
        $handler = new class () {};
        $method = 'testMethod';

        $this->requestStrategy->expects(self::once())
            ->method('addHandlerMethod')
            ->with('test.method', $handler, $method, 0);

        $this->dispatcher->addHandlerMethod('test.method', $handler, $method);
    }

    public function testAddHandlerMethodForNotification(): void
    {
        $handler = new class () {};
        $method = 'testMethod';

        $this->notificationStrategy->expects(self::once())
            ->method('addHandlerMethod')
            ->with('test.notification', $handler, $method, 0);

        $this->dispatcher->addHandlerMethod('test.notification', $handler, $method, 0, true);
    }

    public function testGetHandlers(): void
    {
        $requestHandlers = ['handler1'];
        $notificationHandlers = ['handler2'];

        $this->requestStrategy->method('getHandlers')->willReturn($requestHandlers);
        $this->notificationStrategy->method('getHandlers')->willReturn($notificationHandlers);

        $handlers = $this->dispatcher->getHandlers();

        self::assertEquals(['handler1', 'handler2'], $handlers);
    }

    public function testHandleRequestMessage(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $message = new RequestMessage(1, 'test.method', null);
        $response = $this->createMock(ResponseInterface::class);

        $request->method('getMessage')->willReturn($message);
        $this->requestStrategy->expects(self::once())->method('handle')->with($request)->willReturn($response);

        $result = $this->dispatcher->handle($request);

        self::assertSame($response, $result);
    }

    public function testHandleNotificationMessage(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $message = new NotificationMessage('test.notification', null);
        $response = $this->createMock(ResponseInterface::class);

        $request->method('getMessage')->willReturn($message);
        $this->notificationStrategy->expects(self::once())->method('handle')->with($request)->willReturn($response);

        $result = $this->dispatcher->handle($request);

        self::assertSame($response, $result);
    }
}
