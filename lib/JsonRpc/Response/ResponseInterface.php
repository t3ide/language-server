<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Response;

use Amp\ByteStream\ReadableStream;
use Psr\Http\Message\MessageInterface;

interface ResponseInterface extends MessageInterface
{
    public function getBodyAsStream(): ReadableStream;
}
