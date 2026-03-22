<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Middleware;

use T3IDE\LanguageServer\Core\Request\RequestTracker;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\Middleware\CancellationMiddleware;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;
use T3IDE\LanguageServer\Tests\Integration\Support\RecordingRequestHandler;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

final class CancellationMiddlewareTest extends IntegrationTestCase
{
    public function testRequestWithoutTrackerStillPassesThrough(): void
    {
        $middleware = new CancellationMiddleware();
        $next = new RecordingRequestHandler(new NullResponse());
        $request = $this->createRequest(new RequestMessage(1, RequestMethods::INITIALIZE_REQUEST, null));

        $middleware->process($request, $next);

        self::assertNotNull($next->lastRequest);
        self::assertNull($next->lastRequest->getCancellation());
    }

    public function testRequestWithTrackerGetsCancellationAndIsRemovedAfterwards(): void
    {
        $tracker = new RequestTracker();
        $middleware = new CancellationMiddleware();
        $next = new RecordingRequestHandler(new NullResponse());
        $request = $this->createRequest(
            new RequestMessage(7, RequestMethods::INITIALIZE_REQUEST, null),
            ['lsp.requestTracker' => $tracker]
        );

        $middleware->process($request, $next);

        self::assertNotNull($next->lastRequest);
        self::assertNotNull($next->lastRequest->getCancellation());
        self::assertNull($tracker->getCancellable(7));
    }

    public function testNotificationBypassesCancellationHandling(): void
    {
        $tracker = new RequestTracker();
        $middleware = new CancellationMiddleware();
        $next = new RecordingRequestHandler(new NullResponse());
        $request = $this->createRequest(
            new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, []),
            ['lsp.requestTracker' => $tracker]
        );

        $middleware->process($request, $next);

        self::assertNotNull($next->lastRequest);
        self::assertNull($next->lastRequest->getCancellation());
        self::assertNull($tracker->getCancellable(1));
    }
}
