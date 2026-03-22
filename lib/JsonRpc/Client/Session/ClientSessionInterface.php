<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Session;

use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;

interface ClientSessionInterface
{
    public function getConnection(): AbstractClientConnection;
    public function getDriver(): JsonRpcDriver;
    public function getClient(): RpcClientProxy;

    public function start(): void;

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array;
    public function getAttribute(string $name, mixed $default = null): mixed;
    public function setAttribute(string $name, mixed $value): void;
    public function removeAttribute(string $name): void;
}
