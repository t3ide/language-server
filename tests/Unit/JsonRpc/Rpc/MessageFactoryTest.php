<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\JsonRpc\Rpc;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\MessageFactory;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;

final class MessageFactoryTest extends TestCase
{
    public function testFromJsonCreatesRequestMessage(): void
    {
        $message = MessageFactory::fromJson([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [],
        ]);

        self::assertInstanceOf(RequestMessage::class, $message);
    }

    public function testFromJsonCreatesNotificationMessage(): void
    {
        $message = MessageFactory::fromJson([
            'jsonrpc' => '2.0',
            'method' => 'initialized',
            'params' => [],
        ]);

        self::assertInstanceOf(NotificationMessage::class, $message);
    }

    public function testFromJsonCreatesResponseMessage(): void
    {
        $message = MessageFactory::fromJson([
            'jsonrpc' => '2.0',
            'id' => 1,
            'result' => ['ok' => true],
        ]);

        self::assertInstanceOf(ResponseMessage::class, $message);
    }

    public function testFromJsonCreatesResponseErrorMessage(): void
    {
        $message = MessageFactory::fromJson([
            'jsonrpc' => '2.0',
            'id' => 1,
            'error' => [
                'code' => -32603,
                'message' => 'Boom',
            ],
        ]);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
    }

    public function testFromJsonRejectsUnsupportedJsonRpcVersion(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only JSON-RPC 2.0 is supported');

        MessageFactory::fromJson([
            'jsonrpc' => '1.0',
            'id' => 1,
            'method' => 'initialize',
        ]);
    }

    public function testFromRequestRejectsMissingParsedBody(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Request body is not parsed');

        MessageFactory::fromRequest($request);
    }
}
