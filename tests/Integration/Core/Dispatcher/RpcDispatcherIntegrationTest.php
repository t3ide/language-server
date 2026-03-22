<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Core\Dispatcher;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcher;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\CallableStrategy;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\EventStrategy;
use T3IDE\LanguageServer\Handler\Core\InitializationHandler;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;
use T3IDE\LanguageServer\Tests\Integration\Support\RecordingEventDispatcher;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\InitializeParams;

final class RpcDispatcherIntegrationTest extends IntegrationTestCase
{
    public function testInitializeRequestReturnsInitializeResultAndStoresParams(): void
    {
        $dispatcher = new RpcDispatcher(
            new CallableStrategy(RequestMessage::class),
            new EventStrategy(new RecordingEventDispatcher())
        );
        $dispatcher->addHandler(new InitializationHandler());

        $request = $this->createRequest(new RequestMessage(1, RequestMethods::INITIALIZE_REQUEST, [
            'processId' => 1,
            'rootUri' => 'file:///workspace',
            'capabilities' => [],
        ]));

        $response = $dispatcher->handle($request);
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseMessage::class, $message);
        self::assertSame(1, $message->id);
        self::assertIsArray($message->result);
        self::assertArrayHasKey('capabilities', $message->result);
        self::assertInstanceOf(InitializeParams::class, $request->getClient()->getAttribute(LspClientAttributes::INITIALIZE_PARAMS));
    }

    public function testInitializedNotificationDispatchesEventAndReturnsNullResponse(): void
    {
        $eventDispatcher = new RecordingEventDispatcher();
        $dispatcher = new RpcDispatcher(
            new CallableStrategy(RequestMessage::class),
            new EventStrategy($eventDispatcher)
        );

        $response = $dispatcher->handle(
            $this->createRequest(new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, []))
        );

        self::assertInstanceOf(NullResponse::class, $response);
        self::assertCount(1, $eventDispatcher->events);
    }

    public function testUnknownRequestMethodReturnsErrorResponse(): void
    {
        $dispatcher = new RpcDispatcher(
            new CallableStrategy(RequestMessage::class),
            new EventStrategy(new RecordingEventDispatcher())
        );

        $response = $dispatcher->handle($this->createRequest(new RequestMessage(99, 'unknown/method', null)));
        $message = $this->decodeResponseMessage($response);

        self::assertInstanceOf(ResponseErrorMessage::class, $message);
        self::assertSame(99, $message->id);
    }
}
