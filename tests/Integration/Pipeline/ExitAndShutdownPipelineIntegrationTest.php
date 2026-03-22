<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Pipeline;

use Amp\ByteStream\ReadableBuffer;
use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\WritableBuffer;
use Amp\ByteStream\WritableStream;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\NullLogger;
use T3IDE\LanguageServer\Event\WillShutdownEvent;
use T3IDE\LanguageServer\Handler\Core\ExitAndShutdownHandler;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;
use T3IDE\LanguageServer\JsonRpc\Request\ClosureRequestHandler;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequest;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\Middleware\ExitAndShutdown;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

final class ExitAndShutdownPipelineIntegrationTest extends TestCase
{
    public function testShutdownRequestPassesInitializationBarrierAndDispatchesShutdownEvent(): void
    {
        $connection = new class () extends AbstractClientConnection {
            public bool $closed = false;

            public function getReadableStream(): ReadableStream
            {
                return new ReadableBuffer('');
            }

            public function getWriteableStream(): WritableStream
            {
                return new WritableBuffer();
            }

            public function getLogContext(): array
            {
                return [];
            }

            public function close(): void
            {
                $this->closed = true;
            }

            public function onClose(\Closure $onClose): void
            {
            }

            public function isClosed(): bool
            {
                return $this->closed;
            }
        };

        $driver = new JsonRpcDriver(new ReadableBuffer(''), new WritableBuffer(), new NullLogger());
        $client = $this->createMock(ClientSessionInterface::class);
        $client->method('getConnection')->willReturn($connection);
        $client->method('getDriver')->willReturn($driver);

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher
            ->expects(self::once())
            ->method('dispatch')
            ->with(self::isInstanceOf(WillShutdownEvent::class));

        $handler = new ExitAndShutdownHandler($eventDispatcher, 60000);

        $pipeline = new SimpleMiddlewareRequestHandler(
            [new ExitAndShutdown()],
            new ClosureRequestHandler(static function (ServerRequestInterface $request) use ($handler): ResponseInterface {
                return $handler->shutdown($request) ?? new NullResponse();
            })
        );

        $request = (new ServerRequest($client, '', []))
            ->withParsedBody([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => RequestMethods::SHUTDOWN_REQUEST,
            ])
            ->withMessage(new RequestMessage(1, RequestMethods::SHUTDOWN_REQUEST, null));

        $response = $pipeline->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
    }

    public function testExitNotificationPassesInitializationBarrierAndClosesConnection(): void
    {
        $connection = new class () extends AbstractClientConnection {
            public bool $closed = false;

            public function getReadableStream(): ReadableStream
            {
                return new ReadableBuffer('');
            }

            public function getWriteableStream(): WritableStream
            {
                return new WritableBuffer();
            }

            public function getLogContext(): array
            {
                return [];
            }

            public function close(): void
            {
                $this->closed = true;
            }

            public function onClose(\Closure $onClose): void
            {
            }

            public function isClosed(): bool
            {
                return $this->closed;
            }
        };

        $driver = new JsonRpcDriver(new ReadableBuffer(''), new WritableBuffer(), new NullLogger());
        $client = $this->createMock(ClientSessionInterface::class);
        $client->method('getConnection')->willReturn($connection);
        $client->method('getDriver')->willReturn($driver);

        $handler = new ExitAndShutdownHandler($this->createMock(EventDispatcherInterface::class));

        $pipeline = new SimpleMiddlewareRequestHandler(
            [new ExitAndShutdown()],
            new ClosureRequestHandler(static function (ServerRequestInterface $request) use ($handler): ResponseInterface {
                $handler->exit($request);

                return new NullResponse();
            })
        );

        $request = (new ServerRequest($client, '', []))
            ->withParsedBody([
                'jsonrpc' => '2.0',
                'method' => NotificationMethods::EXIT_NOTIFICATION,
            ])
            ->withMessage(new NotificationMessage(NotificationMethods::EXIT_NOTIFICATION, null));

        $response = $pipeline->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
        self::assertTrue($connection->closed);
    }
}
