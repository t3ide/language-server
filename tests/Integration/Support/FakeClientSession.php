<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Support;

use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;

final class FakeClientSession implements ClientSessionInterface
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(private array $attributes = [])
    {
    }

    public function getConnection(): AbstractClientConnection
    {
        throw new \LogicException('Connection is not available in integration test fake');
    }

    public function getDriver(): JsonRpcDriver
    {
        throw new \LogicException('Driver is not available in integration test fake');
    }

    public function getClient(): RpcClientProxy
    {
        throw new \LogicException('RPC client proxy is not available in integration test fake');
    }

    public function start(): void
    {
        throw new \LogicException('start() is not used in integration test fake');
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function removeAttribute(string $name): void
    {
        unset($this->attributes[$name]);
    }
}
