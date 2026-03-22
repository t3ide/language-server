<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;

final class SimpleMiddlewareRequestHandlerTest extends TestCase
{
    public function testMiddlewaresRunInConfiguredOrder(): void
    {
        $trace = new TraceRecorder();
        $request = $this->createMock(ServerRequestInterface::class);

        $first = new class ($trace) implements MiddlewareInterface {
            public function __construct(private readonly TraceRecorder $trace)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->trace->add('first-before');
                $response = $handler->handle($request);
                $this->trace->add('first-after');

                return $response;
            }
        };

        $second = new class ($trace) implements MiddlewareInterface {
            public function __construct(private readonly TraceRecorder $trace)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->trace->add('second-before');
                $response = $handler->handle($request);
                $this->trace->add('second-after');

                return $response;
            }
        };

        $finalHandler = new class ($trace) implements RequestHandlerInterface {
            public function __construct(private readonly TraceRecorder $trace)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->trace->add('handler');

                return new NullResponse();
            }
        };

        $response = (new SimpleMiddlewareRequestHandler([$first, $second], $finalHandler))->handle($request);

        self::assertInstanceOf(NullResponse::class, $response);
        self::assertSame(
            ['first-before', 'second-before', 'handler', 'second-after', 'first-after'],
            $trace->entries
        );
    }

    public function testModifiedRequestIsForwardedToFinalHandler(): void
    {
        $originalRequest = $this->createMock(ServerRequestInterface::class);
        $modifiedRequest = $this->createMock(ServerRequestInterface::class);

        $middleware = new class ($modifiedRequest) implements MiddlewareInterface {
            public function __construct(private readonly ServerRequestInterface $modifiedRequest)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($this->modifiedRequest);
            }
        };

        $finalHandler = $this->createMock(RequestHandlerInterface::class);
        $finalHandler->expects(self::once())->method('handle')->with($modifiedRequest)->willReturn(new NullResponse());

        $response = (new SimpleMiddlewareRequestHandler([$middleware], $finalHandler))->handle($originalRequest);

        self::assertInstanceOf(NullResponse::class, $response);
    }
}

final class TraceRecorder
{
    /**
     * @var list<string>
     */
    public array $entries = [];

    public function add(string $entry): void
    {
        $this->entries[] = $entry;
    }
}
