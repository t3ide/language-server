<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Pipeline;

use T3IDE\LanguageServer\JsonRpc\Request\ClosureRequestHandler;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\Middleware\ErrorHandler;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;

final class ErrorHandlerIntegrationTest extends IntegrationTestCase
{
    public function testPipelineConvertsRequestExceptionToErrorResponse(): void
    {
        $pipeline = new SimpleMiddlewareRequestHandler(
            [new ErrorHandler()],
            new ClosureRequestHandler(static function () {
                throw new \RuntimeException('Boom');
            })
        );

        $response = $pipeline->handle($this->createRequest(new RequestMessage(5, 'test/method', null)));
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
        self::assertSame(ErrorCode::InternalError, $message->error->code);
    }

    public function testPipelineConvertsNotificationExceptionToNullResponse(): void
    {
        $pipeline = new SimpleMiddlewareRequestHandler(
            [new ErrorHandler()],
            new ClosureRequestHandler(static function () {
                throw new \RuntimeException('Boom');
            })
        );

        $response = $pipeline->handle($this->createRequest(new NotificationMessage('initialized', null)));

        self::assertSame('', $response->getBody()->getContents());
    }
}
