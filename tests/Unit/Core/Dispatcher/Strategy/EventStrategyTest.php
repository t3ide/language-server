<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Dispatcher\Strategy;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\EventStrategy;
use T3IDE\LanguageServer\Event\Notifications\InitializedEvent;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\Tests\Integration\Support\RecordingEventDispatcher;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\InitializedParams;

final class EventStrategyTest extends TestCase
{
    public function testRejectsNonNotificationMessages(): void
    {
        $strategy = new EventStrategy(new RecordingEventDispatcher());
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new RequestMessage(1, 'initialize', []));

        $this->expectException(\RuntimeException::class);

        $strategy->handle($request);
    }

    public function testUnknownNotificationReturnsNullResponse(): void
    {
        $strategy = new EventStrategy(new RecordingEventDispatcher());
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new NotificationMessage('unknown/notification', []));

        $response = $strategy->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
    }

    public function testInitializedNotificationDispatchesEventFromArrayParams(): void
    {
        $dispatcher = new RecordingEventDispatcher();
        $strategy = new EventStrategy($dispatcher);
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, []));

        $response = $strategy->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
        self::assertCount(1, $dispatcher->events);
        self::assertInstanceOf(InitializedEvent::class, $dispatcher->events[0]);
    }

    public function testInitializedNotificationAcceptsAlreadyDeserializedParams(): void
    {
        $dispatcher = new RecordingEventDispatcher();
        $strategy = new EventStrategy($dispatcher);
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn(new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, new InitializedParams()));

        $response = $strategy->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
        self::assertCount(1, $dispatcher->events);
        self::assertInstanceOf(InitializedEvent::class, $dispatcher->events[0]);
    }
}
