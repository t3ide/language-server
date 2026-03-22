<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Middleware;

use Amp\CancelledException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\Middleware\ErrorHandler;

final class ErrorHandlerTest extends TestCase
{
    public function testCancelledRequestReturnsRequestCancelledResponse(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new RequestMessage(1, 'test/method', null));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new CancelledException());

        $response = (new ErrorHandler())->process($request, $handler);
        $body = json_decode($response->getBody()->getContents(), true);

        self::assertIsArray($body);
        self::assertSame(ErrorCode::RequestCancelled->value, $body['error']['code']);
    }

    public function testExceptionInRequestReturnsInternalErrorResponseAndLogs(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new RequestMessage(7, 'test/method', null));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new \RuntimeException('Boom'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        $response = (new ErrorHandler($logger))->process($request, $handler);
        $body = json_decode($response->getBody()->getContents(), true);

        self::assertIsArray($body);
        self::assertSame(ErrorCode::InternalError->value, $body['error']['code']);
        self::assertSame(7, $body['id']);
    }

    public function testExceptionInNotificationReturnsNullResponse(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new NotificationMessage('initialized', null));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new \RuntimeException('Boom'));

        $response = (new ErrorHandler())->process($request, $handler);

        self::assertInstanceOf(NullResponse::class, $response);
    }
}
