<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Client\Session;

use Amp\ByteStream\ReadableBuffer;
use Amp\ByteStream\WritableBuffer;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use T3IDE\LanguageServer\JsonRpc\Client\ClientException;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\StreamClient;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSession;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\MessageParser;
use T3IDE\LanguageServer\JsonRpc\Request\ClosureRequestHandler;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\Response;
use T3IDE\LanguageServer\JsonRpc\Rpc\MessageFactory;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServerProtocol\Enumeration\MessageType;
use T3IDE\LanguageServerProtocol\Structure\ShowMessageRequestParams;

final class ClientSessionIntegrationTest extends TestCase
{
    public function testStartDispatchesIncomingRequestAndWritesResponse(): void
    {
        $input = new ReadableBuffer($this->frame([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [],
        ]));
        $output = new WritableBuffer();
        $handledMessages = 0;

        $session = new ClientSession(
            new ClosureRequestHandler(function ($request) use (&$handledMessages) {
                ++$handledMessages;
                $message = $request->getMessage();
                self::assertInstanceOf(RequestMessage::class, $message);

                return new Response(new ResponseMessage($message->id, ['ok' => true]));
            }),
            new StreamClient($input, $output),
            new NullLogger()
        );

        $session->start();
        $output->close();

        self::assertSame(1, $handledMessages);

        $written = $this->parseSingleMessage($output->buffer());
        self::assertIsArray($written);

        $decodedResponse = json_decode($written['body'], true);
        self::assertIsArray($decodedResponse);

        $response = MessageFactory::fromJson($decodedResponse);
        self::assertInstanceOf(ResponseMessage::class, $response);
        self::assertSame(1, $response->id);
        self::assertSame(['ok' => true], $response->result);
    }

    public function testStartHandlesNotificationWithoutWritingResponse(): void
    {
        $input = new ReadableBuffer($this->frame([
            'jsonrpc' => '2.0',
            'method' => 'initialized',
            'params' => [],
        ]));
        $output = new WritableBuffer();
        $handledMessages = 0;

        $session = new ClientSession(
            new ClosureRequestHandler(function ($request) use (&$handledMessages) {
                ++$handledMessages;
                self::assertInstanceOf(NotificationMessage::class, $request->getMessage());

                return new NullResponse();
            }),
            new StreamClient($input, $output),
            new NullLogger()
        );

        $session->start();
        $output->close();

        self::assertSame(1, $handledMessages);
        self::assertSame('', $output->buffer());
    }

    public function testStartRoutesIncomingResponseToPendingClientRequest(): void
    {
        $input = new ReadableBuffer($this->frame([
            'jsonrpc' => '2.0',
            'id' => 1,
            'result' => ['ok' => true],
        ]));
        $output = new WritableBuffer();
        $handlerInvocations = 0;

        $session = new ClientSession(
            new ClosureRequestHandler(function () use (&$handlerInvocations) {
                ++$handlerInvocations;

                return new NullResponse();
            }),
            new StreamClient($input, $output),
            new NullLogger()
        );

        $future = $session->getClient()->request('window/showMessageRequest', new ShowMessageRequestParams(MessageType::TypeInfo, 'test'));
        $session->start();

        self::assertSame(0, $handlerInvocations);
        self::assertSame(['ok' => true], $future->await());
    }

    public function testStartRoutesIncomingErrorResponseToPendingClientRequest(): void
    {
        $input = new ReadableBuffer($this->frame([
            'jsonrpc' => '2.0',
            'id' => 1,
            'error' => [
                'code' => -32603,
                'message' => 'Boom',
            ],
        ]));
        $output = new WritableBuffer();

        $session = new ClientSession(
            new ClosureRequestHandler(fn() => new NullResponse()),
            new StreamClient($input, $output),
            new NullLogger()
        );

        $future = $session->getClient()->request('window/showMessageRequest', new ShowMessageRequestParams(MessageType::TypeInfo, 'test'));
        $session->start();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Response returned an error: Boom (-32603)');

        $future->await();
    }

    public function testStartRejectsInvalidJsonPayload(): void
    {
        $session = new ClientSession(
            new ClosureRequestHandler(fn() => new NullResponse()),
            new StreamClient(new ReadableBuffer("Content-Length: 7\r\n\r\ninvalid"), new WritableBuffer()),
            new NullLogger()
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Incoming JSON-RPC body must decode to an object');

        $session->start();
    }

    public function testStartRejectsScalarJsonPayload(): void
    {
        $session = new ClientSession(
            new ClosureRequestHandler(fn() => new NullResponse()),
            new StreamClient(new ReadableBuffer("Content-Length: 1\r\n\r\n1"), new WritableBuffer()),
            new NullLogger()
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Incoming JSON-RPC body must decode to an object');

        $session->start();
    }

    public function testStartRethrowsHandlerExceptions(): void
    {
        $session = new ClientSession(
            new ClosureRequestHandler(static function () {
                throw new \RuntimeException('Handler boom');
            }),
            new StreamClient(new ReadableBuffer($this->frame([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
                'params' => [],
            ])), new WritableBuffer()),
            new NullLogger()
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Handler boom');

        $session->start();
    }

    public function testStartRethrowsClientExceptionUnchanged(): void
    {
        $throwingHandler = new class () {
            public ?ClientSession $session = null;

            public function __invoke(): NullResponse
            {
                if ($this->session === null) {
                    throw new \RuntimeException('Session not initialized');
                }

                throw new ClientException($this->session, 'Client boom');
            }
        };

        $session = new ClientSession(
            new ClosureRequestHandler($throwingHandler(...)),
            new StreamClient(new ReadableBuffer($this->frame([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
                'params' => [],
            ])), new WritableBuffer()),
            new NullLogger()
        );
        $throwingHandler->session = $session;

        try {
            $session->start();
            self::fail('Expected ClientException to be rethrown');
        } catch (ClientException $exception) {
            self::assertSame('Client boom', $exception->getMessage());
            self::assertSame($session, $exception->getClient());
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function frame(array $payload): string
    {
        $json = json_encode($payload);
        self::assertIsString($json);

        return 'Content-Length: ' . strlen($json) . "\r\n\r\n" . $json;
    }

    /**
     * @return array{headers: array<non-empty-string, list<string>>, body: string}|null
     */
    private function parseSingleMessage(string $rawMessage): ?array
    {
        $parser = new MessageParser();
        $parser->append($rawMessage);

        return $parser->parseMessage();
    }
}
