<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Middleware;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Constants\LspRequestAttributes;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\Middleware\InitializationConditions;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;
use T3IDE\LanguageServer\Tests\Integration\Support\RecordingRequestHandler;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

final class InitializationConditionsTest extends IntegrationTestCase
{
    public function testRejectsRequestsBeforeInitialization(): void
    {
        $middleware = new InitializationConditions();
        $next = new RecordingRequestHandler();
        $request = $this->createRequest(new RequestMessage(1, 'textDocument/hover', ['uri' => 'file:///foo']));

        $response = $middleware->process($request, $next);
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
        self::assertSame(ErrorCode::ServerNotInitialized, $message->error->code);
        self::assertNull($next->lastRequest);
    }

    public function testMarksClientInitializedOnInitializedNotification(): void
    {
        $middleware = new InitializationConditions();
        $next = new RecordingRequestHandler();
        $request = $this->createRequest(new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, []));

        $middleware->process($request, $next);

        self::assertNotNull($next->lastRequest);
        self::assertTrue($request->getClient()->getAttribute(LspClientAttributes::INITIALIZED));
    }

    public function testRejectsSecondInitializeRequest(): void
    {
        $middleware = new InitializationConditions();
        $next = new RecordingRequestHandler();
        $request = $this->createRequest(
            new RequestMessage(1, RequestMethods::INITIALIZE_REQUEST, [
                'processId' => 1,
                'rootUri' => 'file:///workspace',
                'capabilities' => [],
            ]),
            [LspClientAttributes::INITIALIZED => true]
        );

        $response = $middleware->process($request, $next);
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
        self::assertSame(ErrorCode::InternalError, $message->error->code);
        self::assertNull($next->lastRequest);
    }

    public function testPassesInitializeRequestToNextHandler(): void
    {
        $middleware = new InitializationConditions();
        $next = new RecordingRequestHandler();
        $request = $this->createRequest(new RequestMessage(1, RequestMethods::INITIALIZE_REQUEST, [
            'processId' => 1,
            'rootUri' => 'file:///workspace',
            'capabilities' => [],
        ]));

        $response = $middleware->process($request, $next);

        self::assertSame($next->lastRequest?->getAttribute(LspRequestAttributes::INITIALIZED), null);
        self::assertSame('', $response->getBody()->getContents());
    }
}
