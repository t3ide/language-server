<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

final class MessageFactory
{
    public static function fromRequest(ServerRequestInterface $request): Message
    {
        $parsedBody = $request->getParsedBody();
        if ($parsedBody === null) {
            throw new \RuntimeException('Request body is not parsed', 1755960394);
        }

        return static::fromJson($parsedBody);
    }

    /**
     * @param array<array-key, mixed> $body
     */
    public static function fromJson(array $body): Message
    {
        if (($body['jsonrpc'] ?? null) !== '2.0') {
            throw new \RuntimeException('Only JSON-RPC 2.0 is supported', 1755617476);
        }
        // We only accept JSON-RPC 2.0 requests
        unset($body['jsonrpc']);

        if (array_key_exists('error', $body)) {
            return ResponseErrorMessage::fromArray($body);
        }

        if (array_key_exists('result', $body)) {
            return ResponseMessage::fromArray($body);
        }

        if (($body['id'] ?? null) === null) {
            return NotificationMessage::fromArray($body);
        }

        return RequestMessage::fromArray($body);
    }
}
