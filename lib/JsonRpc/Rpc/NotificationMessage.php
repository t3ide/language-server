<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;

final class NotificationMessage extends Message
{
    /**
     * @param array<array-key, mixed>|LspBaseStructure|null $params
     */
    public function __construct(
        public readonly string $method,
        public readonly array|LspBaseStructure|null $params,
        string $version = '2.0'
    ) {
        parent::__construct($version);
    }

    /**
     * @param array<array-key, mixed> $array
     */
    public static function fromArray(array $array): static
    {
        $method = $array['method'] ?? null;
        $params = $array['params'] ?? null;
        $version = $array['jsonrpc'] ?? '2.0';

        static::validateVersion($version);
        static::validateMethod($method);
        static::validateParams($params);

        return new self($method, $params, $version);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'jsonrpc' => $this->version,
            'method' => $this->method,
            'params' => $this->params,
        ];
    }
}
