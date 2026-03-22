<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Connection;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\WritableStream;
use Amp\Socket\Socket;

class SocketClient extends AbstractClientConnection
{
    public function __construct(private readonly Socket $socket)
    {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLogContext(): array
    {
        return ['address' => $this->socket->getRemoteAddress()];
    }

    public function getReadableStream(): ReadableStream
    {
        return $this->socket;
    }

    public function getWriteableStream(): WritableStream
    {
        return $this->socket;
    }

    public function close(): void
    {
        $this->socket->close();
    }

    public function onClose(\Closure $onClose): void
    {
        $this->socket->onClose($onClose);
    }

    public function isClosed(): bool
    {
        return $this->socket->isClosed();
    }
}
