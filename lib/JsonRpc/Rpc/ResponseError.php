<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

final class ResponseError implements \JsonSerializable
{
    public function __construct(
        public readonly ErrorCode|int $code,
        public readonly string $message,
        public readonly mixed $data = null
    ) {
    }

    /**
     * @param array<array-key, mixed> $array
     */
    public static function fromArray(array $array): static
    {
        $code = $array['code'] ?? null;
        $message = $array['message'] ?? null;

        if ((!is_int($code) && !is_string($code)) || !is_string($message)) {
            throw new \InvalidArgumentException('Invalid response error payload', 1755960850);
        }

        return new self(
            ErrorCode::tryFrom($code) ?? (int)$code,
            $message,
            $array['data'] ?? null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'message' => $this->message,
            'data' => $this->data,
        ];
    }
}
