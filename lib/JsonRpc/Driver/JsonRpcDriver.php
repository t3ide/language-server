<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Driver;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\StreamException;
use Amp\ByteStream\WritableStream;
use Amp\CancelledException;
use Amp\DeferredCancellation;
use Amp\Future;
use Amp\Pipeline\Pipeline;
use Amp\Pipeline\Queue;
use Psr\Log\LoggerInterface as PsrLogger;
use T3IDE\LanguageServer\JsonRpc\Client\ClientException;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\MessageParser;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\Rfc7230;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

use function Amp\async;

/**
 * @phpstan-import-type HeaderMapType from \T3IDE\LanguageServer\JsonRpc\Request\Message
 * @phpstan-import-type ParsedMessage from \T3IDE\LanguageServer\JsonRpc\Driver\Internal\MessageParser
 */
final class JsonRpcDriver
{
    /**
     * @var Queue<ParsedMessage>
     */
    private readonly Queue $queue;

    private readonly DeferredCancellation $deferredCancellation;
    private bool $stopping = false;
    public readonly int $id;

    /**
     * @var Future<void>
     */
    private readonly Future $reader;
    private readonly MessageParser $messageParser;

    public function __construct(
        private readonly ReadableStream $input,
        private readonly WritableStream $output,
        private readonly PsrLogger $logger,
        private readonly int $headerSizeLimit = MessageParser::DEFAULT_HEADER_SIZE_LIMIT,
        private readonly int $bodySizeLimit = MessageParser::DEFAULT_BODY_SIZE_LIMIT,
    ) {
        static $id = 1;
        $this->id = $id++;
        $this->queue = new Queue();
        $this->messageParser = new MessageParser($this->headerSizeLimit, $this->bodySizeLimit);
        $this->deferredCancellation = new DeferredCancellation();
        /** @var Future<void> $reader */
        $reader = async(fn() => $this->startReader());
        $this->reader = $reader;
    }

    /**
     * @return Pipeline<ParsedMessage>
     */
    public function getMessages(): Pipeline
    {
        return $this->queue->pipe();
    }

    private function startReader(): void
    {
        $cancellation = $this->deferredCancellation->getCancellation();
        try {
            while (!$this->stopping && ($chunk = $this->input->read($cancellation)) !== null) {
                $this->messageParser->append($chunk);
                while (($message = $this->messageParser->parseMessage()) !== null) {
                    $this->logger->debug('Message parsed', ['message' => $message]);
                    $this->queue->push($message);
                }
            }
            if ($this->messageParser->hasData()) {
                throw new DriverException($this, 'Unparsable data left', 1755623351);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Driver stopped reading', ['exception' => $e]);
        } finally {
            if (!$this->queue->isComplete()) {
                $this->queue->complete();
            }
            // $this->removeTimeout();
            $this->deferredCancellation->cancel();
            $this->reader->ignore();
        }
    }

    public function write(ResponseInterface $response): void
    {
        if (!$response->hasHeader('Content-Length')) {
            $response = $response->withAddedHeader('Content-Length', (string)$response->getBody()->getSize());
        }
        if (!$response->hasHeader('Content-Type')) {
            $response = $response->withAddedHeader('Content-Type', 'application/vscode-jsonrpc; charset=utf-8');
        }
        $this->send($response)->await();
    }

    /**
     * JSONRPC response writer.
     *
     * @return Future<void>
     */
    private function send(ResponseInterface $response): Future
    {
        /** @var Future<void> $ret */
        $ret = async(function () use ($response): void {
            /** @var HeaderMapType $headers */
            $headers = $response->getHeaders();

            $chunk = Rfc7230::formatHeaders($headers) . "\r\n";

            $this->logger->debug('Send message', [$chunk, $response->getBody()->getContents()]);

            $wrote = 0;

            try {
                $this->output->write($chunk);

                $chunk = null; // Required for the finally, not directly overwritten, even if your IDE says otherwise.

                $body = $response->getBodyAsStream();

                $cancellation = $this->deferredCancellation->getCancellation();

                while (null !== $chunk = $body->read($cancellation)) {
                    if ($chunk === '') {
                        continue;
                    }
                    $wrote += strlen($chunk);

                    $this->output->write($chunk);
                }
                $this->logger->debug('Send done');
            } catch (StreamException | ClientException | CancelledException) {
                return;
            }
        });
        return $ret;
    }

    public function stop(): void
    {
        $this->stopping = true;
        if (!$this->queue->isComplete()) {
            $this->queue->complete();
        }
        $this->deferredCancellation->cancel();
        $this->reader->ignore();
    }
}
