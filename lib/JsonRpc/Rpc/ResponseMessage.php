<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

final class ResponseMessage extends Message
{
    public function __construct(
        public readonly string|int $id,
        public readonly mixed $result,
        string $version = '2.0'
    ) {
        parent::__construct($version);
    }

    /**
     * @param array<array-key, mixed> $array
     */
    public static function fromArray(array $array): static
    {
        $id = $array['id'] ?? null;
        $version = $array['jsonrpc'] ?? '2.0';

        static::validateIdAndNotNull($id);
        static::validateVersion($version);

        return new self($id, $array['result'], $version);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'jsonrpc' => $this->version,
            'id' => $this->id,
            'result' => $this->result,
        ];
    }
}
