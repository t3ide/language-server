<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\JsonRpc\Client;

use Amp\ByteStream\ReadableBuffer;
use Amp\ByteStream\WritableBuffer;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\MessageParser;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message;
use T3IDE\LanguageServer\JsonRpc\Rpc\MessageFactory;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseError;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServerProtocol\Enumeration\MessageType;
use T3IDE\LanguageServerProtocol\Structure\ShowMessageRequestParams;

final class RpcClientProxyTest extends TestCase
{
    public function testRequestWritesJsonRpcRequestAndCompletesFuture(): void
    {
        [$proxy, $output] = $this->createProxy();

        $future = $proxy->request(
            'window/showMessageRequest',
            new ShowMessageRequestParams(MessageType::TypeInfo, 'Hello')
        );
        $proxy->handleResponse(new ResponseMessage(1, ['accepted' => true]));

        self::assertSame(['accepted' => true], $future->await());

        $message = $this->parseWrittenMessage($output);
        self::assertInstanceOf(RequestMessage::class, $message);
        self::assertSame('window/showMessageRequest', $message->method);
    }

    public function testNotifyWritesNotification(): void
    {
        [$proxy, $output] = $this->createProxy();

        $proxy->notify('initialized', null);

        $message = $this->parseWrittenMessage($output);
        self::assertInstanceOf(NotificationMessage::class, $message);
        self::assertSame('initialized', $message->method);
    }

    public function testResponseErrorFailsPendingFuture(): void
    {
        [$proxy] = $this->createProxy();

        $future = $proxy->request(
            'window/showMessageRequest',
            new ShowMessageRequestParams(MessageType::TypeInfo, 'Hello')
        );
        $proxy->handleResponse(new ResponseErrorMessage(1, new ResponseError(-32603, 'Boom')));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Response returned an error: Boom (-32603)');

        $future->await();
    }

    public function testNullIdResponseErrorIsIgnored(): void
    {
        [$proxy] = $this->createProxy();

        $future = $proxy->request(
            'window/showMessageRequest',
            new ShowMessageRequestParams(MessageType::TypeInfo, 'Hello')
        );
        $proxy->handleResponse(new ResponseErrorMessage(null, new ResponseError(-32603, 'Boom')));
        $proxy->handleResponse(new ResponseMessage(1, ['accepted' => true]));

        self::assertSame(['accepted' => true], $future->await());
    }

    /**
     * @return array{RpcClientProxy, WritableBuffer}
     */
    private function createProxy(): array
    {
        $output = new WritableBuffer();
        $driver = new JsonRpcDriver(new ReadableBuffer(''), $output, new NullLogger());

        return [new RpcClientProxy($driver), $output];
    }

    private function parseWrittenMessage(WritableBuffer $output): Message
    {
        $output->close();
        $parser = new MessageParser();
        $parser->append($output->buffer());
        $parsed = $parser->parseMessage();

        self::assertIsArray($parsed);
        $decoded = json_decode($parsed['body'], true);
        self::assertIsArray($decoded);

        return MessageFactory::fromJson($decoded);
    }
}
