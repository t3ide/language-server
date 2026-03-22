<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Dispatcher\Strategy;

use Amp\Cancellation;
use Amp\DeferredCancellation;
use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\CallableStrategy;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

final class CallableStrategyTest extends TestCase
{
    public function testReturnsMethodNotFoundForUnknownRequest(): void
    {
        $strategy = new CallableStrategy(RequestMessage::class);
        $request = $this->createRequest(new RequestMessage(1, RequestMethods::HOVER_REQUEST, ['textDocument' => ['uri' => 'file:///a'], 'position' => ['line' => 0, 'character' => 0]]));

        $response = $strategy->handle($request);
        $body = json_decode($response->getBody()->getContents(), true);

        self::assertIsArray($body);
        self::assertSame(-32601, $body['error']['code']);
    }

    public function testReturnsInternalErrorForRegisteredButUndefinedRequest(): void
    {
        $strategy = new CallableStrategy(RequestMessage::class);
        $strategy->addHandlerMethod('custom/test', new class () {
            /**
             * @return array{ok: true}
             */
            public function handle(mixed $params, ServerRequestInterface $request): array
            {
                return ['ok' => true];
            }
        }, 'handle');

        $request = $this->createRequest(new RequestMessage(2, 'custom/test', []));
        $response = $strategy->handle($request);
        $body = json_decode($response->getBody()->getContents(), true);

        self::assertIsArray($body);
        self::assertSame(-32603, $body['error']['code']);
    }

    public function testNotificationReturnsNullResponseAfterHandlerExecution(): void
    {
        $strategy = new CallableStrategy(NotificationMessage::class);
        $state = new \stdClass();
        $state->called = false;
        $strategy->addHandlerMethod(NotificationMethods::INITIALIZED_NOTIFICATION, new class ($state) {
            public function __construct(private readonly \stdClass $state)
            {
            }

            /**
             * @return array{ignored: true}
             */
            public function handle(mixed $params, ServerRequestInterface $request): array
            {
                $this->state->called = true;

                return ['ignored' => true];
            }
        }, 'handle');

        $response = $strategy->handle($this->createRequest(new NotificationMessage(NotificationMethods::INITIALIZED_NOTIFICATION, [])));

        self::assertTrue($state->called);
        self::assertInstanceOf(NullResponse::class, $response);
    }

    public function testInvalidHandlerResultThrowsRuntimeException(): void
    {
        $strategy = new CallableStrategy(RequestMessage::class);
        $strategy->addHandlerMethod(RequestMethods::INITIALIZE_REQUEST, new class () {
            public function handle(mixed $params, ServerRequestInterface $request): string
            {
                return 'invalid';
            }
        }, 'handle');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('RPC handlers must return a response, array, LSP structure or null');

        $strategy->handle($this->createRequest(new RequestMessage(3, RequestMethods::INITIALIZE_REQUEST, [
            'processId' => 1,
            'rootUri' => 'file:///workspace',
            'capabilities' => [],
        ])));
    }

    public function testCancelledRequestReturnsNullResponse(): void
    {
        $strategy = new CallableStrategy(RequestMessage::class);
        $strategy->addHandlerMethod(RequestMethods::INITIALIZE_REQUEST, new class () {
            /**
             * @return array{ok: true}
             */
            public function handle(mixed $params, ServerRequestInterface $request): array
            {
                return ['ok' => true];
            }
        }, 'handle');

        $cancellation = new DeferredCancellation();
        $cancellation->cancel();

        $request = $this->createRequest(new RequestMessage(4, RequestMethods::INITIALIZE_REQUEST, [
            'processId' => 1,
            'rootUri' => 'file:///workspace',
            'capabilities' => [],
        ]), $cancellation->getCancellation());

        $response = $strategy->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
    }

    private function createRequest(RequestMessage|NotificationMessage $message, ?Cancellation $cancellation = null): ServerRequestInterface
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMessage')->willReturn($message);
        $request->method('getCancellation')->willReturn($cancellation);

        return $request;
    }
}
