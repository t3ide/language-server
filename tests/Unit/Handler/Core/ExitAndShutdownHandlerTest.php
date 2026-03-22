<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Handler\Core;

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
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;

class ExitAndShutdownHandlerTest extends TestCase
{
    public function testExitStopsDriverAndClosesConnection(): void
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $handler = new ExitAndShutdownHandler($eventDispatcher);

        $connection = new class () extends AbstractClientConnection {
            public bool $closed = false;

            private readonly ReadableBuffer $readable;
            private readonly WritableBuffer $writable;

            public function __construct()
            {
                parent::__construct();
                $this->readable = new ReadableBuffer('');
                $this->writable = new WritableBuffer();
            }

            public function getReadableStream(): ReadableStream
            {
                return $this->readable;
            }

            public function getWriteableStream(): WritableStream
            {
                return $this->writable;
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

        $driver = new JsonRpcDriver(
            new ReadableBuffer(''),
            new WritableBuffer(),
            new NullLogger(),
        );

        $client = $this->createMock(ClientSessionInterface::class);
        $client->method('getDriver')->willReturn($driver);
        $client->method('getConnection')->willReturn($connection);

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getClient')->willReturn($client);

        $handler->exit($request);

        self::assertTrue($connection->closed);
    }

    public function testShutdownDispatchesEventAndRejectsSecondShutdown(): void
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher
            ->expects(self::once())
            ->method('dispatch')
            ->with(self::isInstanceOf(WillShutdownEvent::class));

        $handler = new ExitAndShutdownHandler($eventDispatcher, 0);

        $connection = new class () extends AbstractClientConnection {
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
            }

            public function onClose(\Closure $onClose): void
            {
            }

            public function isClosed(): bool
            {
                return false;
            }
        };

        $driver = new JsonRpcDriver(
            new ReadableBuffer(''),
            new WritableBuffer(),
            new NullLogger(),
        );

        $client = $this->createMock(ClientSessionInterface::class);
        $client->method('getDriver')->willReturn($driver);
        $client->method('getConnection')->willReturn($connection);

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getClient')->willReturn($client);
        $request->method('getMessage')->willReturn(new RequestMessage(1, 'shutdown', null));

        self::assertNull($handler->shutdown($request));

        $secondShutdown = $handler->shutdown($request);
        self::assertInstanceOf(ResponseInterface::class, $secondShutdown);
    }
}
