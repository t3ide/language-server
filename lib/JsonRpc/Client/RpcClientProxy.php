<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client;

use Amp\DeferredFuture;
use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\Api\ClientApi;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;
use T3IDE\LanguageServer\JsonRpc\Response\Response;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;

final class RpcClientProxy
{
    private int $nextId = 1;

    /**
     * @var array<int, DeferredFuture<mixed>>
     */
    private array $pending = [];

    public readonly ClientApi $api;

    public function __construct(private readonly JsonRpcDriver $driver)
    {
        $this->api = new ClientApi($this);
    }

    /**
     * @param array<array-key, mixed>|LspBaseStructure|null $params
     *
     * @return Future<mixed>
     */
    public function request(string $method, array|LspBaseStructure|null $params): Future
    {
        $id = $this->nextId++;

        $deferred = new DeferredFuture();
        $this->pending[$id] = $deferred;
        $this->driver->write(
            new Response(
                new RequestMessage(
                    $id,
                    $method,
                    $params
                )
            )
        );

        return $deferred->getFuture();
    }

    /**
     * @param array<array-key, mixed>|LspBaseStructure|null $params
     */
    public function notify(string $method, array|LspBaseStructure|null $params = null): void
    {
        $this->driver->write(
            new Response(
                new NotificationMessage(
                    $method,
                    $params
                )
            )
        );
    }

    /**
     * @param int|string $id
     *
     * @return DeferredFuture<mixed>|null
     */
    protected function getPending(int|string $id): ?DeferredFuture
    {
        if (!isset($this->pending[$id])) {
            return null;
        }

        $deferred = $this->pending[$id];
        unset($this->pending[$id]);
        return $deferred;
    }

    public function handleResponse(Message $message): void
    {
        $deferred = null;
        if ($message instanceof ResponseMessage) {
            $deferred = $this->getPending($message->id);
            $deferred?->complete($message->result);
        } elseif ($message instanceof ResponseErrorMessage && $message->id !== null) {
            $deferred = $this->getPending($message->id);
            $errorCode = $message->error->code instanceof \BackedEnum ? $message->error->code->value : $message->error->code;
            $deferred?->error(
                new \RuntimeException(
                    'Response returned an error: ' . $message->error->message . ' (' . $errorCode . ')'
                )
            );
        }
    }
}
