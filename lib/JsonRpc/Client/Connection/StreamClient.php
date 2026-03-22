<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Connection;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\WritableStream;

class StreamClient extends AbstractClientConnection
{
    public function __construct(
        public readonly ReadableStream $readableStream,
        public readonly WritableStream $writableStream
    ) {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLogContext(): array
    {
        return ['stdio' => true];
    }

    public function getReadableStream(): ReadableStream
    {
        return $this->readableStream;
    }

    public function getWriteableStream(): WritableStream
    {
        return $this->writableStream;
    }

    public function close(): void
    {
        $this->readableStream->close();
        $this->writableStream->close();
    }

    public function onClose(\Closure $onClose): void
    {
        $this->readableStream->onClose($onClose);
        $this->writableStream->onClose($onClose);
    }

    public function isClosed(): bool
    {
        return $this->readableStream->isClosed() && $this->writableStream->isClosed();
    }
}
