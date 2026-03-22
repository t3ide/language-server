<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Support;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequest;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message;
use T3IDE\LanguageServer\JsonRpc\Rpc\MessageFactory;

abstract class IntegrationTestCase extends TestCase
{
    /**
     * @param array<string, mixed> $sessionAttributes
     * @param array<string, mixed> $requestAttributes
     */
    protected function createRequest(
        Message $message,
        array $sessionAttributes = [],
        array $requestAttributes = []
    ): ServerRequest {
        $payload = $message->toArray();
        $body = json_encode($payload);
        self::assertIsString($body);

        $request = (new ServerRequest(new FakeClientSession($sessionAttributes), $body, []))
            ->withParsedBody($payload)
            ->withMessage($message);

        foreach ($requestAttributes as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        return $request;
    }

    protected function decodeResponseMessage(ResponseInterface $response): Message
    {
        $decoded = json_decode($response->getBody()->getContents(), true);
        self::assertIsArray($decoded);

        return MessageFactory::fromJson($decoded);
    }
}
