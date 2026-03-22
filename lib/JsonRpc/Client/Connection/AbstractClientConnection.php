<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Connection;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\WritableStream;
use Amp\Closable;

abstract class AbstractClientConnection implements Closable
{
    public readonly int $id;

    public function __construct()
    {
        static $id = 0;
        $this->id = $id++;
    }

    abstract public function getReadableStream(): ReadableStream;
    abstract public function getWriteableStream(): WritableStream;

    /**
     * @return array<string, mixed>
     */
    abstract public function getLogContext(): array;

    abstract public function close(): void;
}
