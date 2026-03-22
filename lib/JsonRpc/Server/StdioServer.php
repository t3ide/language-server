<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Server;

use Amp\ByteStream\ReadableResourceStream;
use Amp\ByteStream\WritableResourceStream;
use Revolt\EventLoop;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\StreamClient;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;

class StdioServer extends AbstractServer
{
    protected function startPrepare(RequestHandlerInterface $requestHandler): void
    {
    }

    protected function startStart(RequestHandlerInterface $requestHandler): void
    {
        $this->logger->info('Listening on stdio');
        $readStram = new ReadableResourceStream(STDIN);
        $writeStream = new WritableResourceStream(STDOUT);
        $client = new StreamClient($readStram, $writeStream);

        EventLoop::queue(fn() => $this->handleClient($client, $requestHandler));
    }

    protected function stopCleanup(): void
    {
    }

    protected function stopFinal(): void
    {
    }

    protected function clientHandled(): void
    {
        if ($this->status === JsonRpcServerStatus::Started) {
            $this->stop();
        }
    }
}
