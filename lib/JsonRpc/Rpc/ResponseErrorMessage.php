<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

final class ResponseErrorMessage extends Message implements \JsonSerializable
{
    public function __construct(
        public readonly string|int|null $id,
        public readonly ResponseError $error,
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
        $error = $array['error'] ?? null;
        $version = $array['jsonrpc'] ?? '2.0';

        static::validateId($id);
        static::validateVersion($version);

        if (!is_array($error)) {
            throw new \InvalidArgumentException('Invalid response error message payload', 1755960851);
        }

        return new self($id, ResponseError::fromArray($error), $version);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'jsonrpc' => $this->version,
            'id' => $this->id,
            'error' => $this->error,
        ];
    }
}
