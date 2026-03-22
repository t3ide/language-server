<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Pipeline;

use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcher;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\CallableStrategy;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\EventStrategy;
use T3IDE\LanguageServer\Core\Request\RequestTracker;
use T3IDE\LanguageServer\Handler\Core\InitializationHandler;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServer\Middleware\CancellationMiddleware;
use T3IDE\LanguageServer\Middleware\InitializationConditions;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;
use T3IDE\LanguageServer\Tests\Integration\Support\RecordingEventDispatcher;

final class RequestPipelineIntegrationTest extends IntegrationTestCase
{
    public function testInitializedRequestFlowsThroughMiddlewareStackAndDispatcher(): void
    {
        $tracker = new RequestTracker();
        $dispatcher = new RpcDispatcher(
            new CallableStrategy(RequestMessage::class),
            new EventStrategy(new RecordingEventDispatcher())
        );
        $dispatcher->addHandler(new InitializationHandler());

        $pipeline = new SimpleMiddlewareRequestHandler(
            [new InitializationConditions(), new CancellationMiddleware()],
            $dispatcher
        );

        $response = $pipeline->handle($this->createRequest(
            new RequestMessage(10, 'initialize', [
                'processId' => 1,
                'rootUri' => 'file:///workspace',
                'capabilities' => [],
            ]),
            ['lsp.requestTracker' => $tracker]
        ));
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseMessage::class, $message);
        self::assertSame(10, $message->id);
        self::assertIsArray($message->result);
        self::assertArrayHasKey('capabilities', $message->result);
        self::assertNull($tracker->getCancellable(10));
    }

    public function testMiddlewareStackRejectsUnknownRequestBeforeDispatcherHandlesIt(): void
    {
        $dispatcher = new RpcDispatcher(
            new CallableStrategy(RequestMessage::class),
            new EventStrategy(new RecordingEventDispatcher())
        );
        $pipeline = new SimpleMiddlewareRequestHandler(
            [new InitializationConditions(), new CancellationMiddleware()],
            $dispatcher
        );

        $response = $pipeline->handle($this->createRequest(
            new RequestMessage(11, 'unknown/method', null)
        ));
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
        self::assertSame(ErrorCode::ServerNotInitialized, $message->error->code);
    }
}
