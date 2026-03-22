<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Session;

use Psr\Log\LoggerInterface;
use T3IDE\LanguageServer\JsonRpc\Client\ClientException;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequest;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Rpc\MessageFactory;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;

class ClientSession implements ClientSessionInterface
{
    private readonly JsonRpcDriver $driver;
    private readonly RpcClientProxy $proxy;

    /**
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    public function __construct(
        protected readonly RequestHandlerInterface $requestHandler,
        protected readonly AbstractClientConnection $clientConnection,
        protected readonly LoggerInterface $logger
    ) {
        $this->driver = new JsonRpcDriver(
            $clientConnection->getReadableStream(),
            $clientConnection->getWriteableStream(),
            $logger
        );
        $this->proxy = new RpcClientProxy($this->driver);
    }

    public function getConnection(): AbstractClientConnection
    {
        return $this->clientConnection;
    }

    public function getDriver(): JsonRpcDriver
    {
        return $this->driver;
    }

    public function getClient(): RpcClientProxy
    {
        return $this->proxy;
    }

    public function start(): void
    {
        foreach ($this->driver->getMessages() as $message) {
            $this->logger->debug('Request message read', $message);
            $response = null;
            try {
                $decodedBody = json_decode($message['body'], true);
                if (!is_array($decodedBody)) {
                    throw new \RuntimeException('Incoming JSON-RPC body must decode to an object', 1755960847);
                }

                self::assertStringKeyedArray($decodedBody, 'Incoming JSON-RPC body must decode to an object', 1755960847);

                $requestMessage = MessageFactory::fromJson($decodedBody);
                if ($requestMessage instanceof RequestMessage || $requestMessage instanceof NotificationMessage) {
                    $request = (new ServerRequest($this, $message['body'], $message['headers']))
                        ->withParsedBody($decodedBody)
                        ->withMessage($requestMessage);
                    $response = $this->requestHandler->handle($request);
                } elseif ($requestMessage instanceof ResponseMessage || $requestMessage instanceof ResponseErrorMessage) {
                    $this->proxy->handleResponse($requestMessage);
                }
            } catch (ClientException $exception) {
                throw $exception;
            } catch (\Throwable $exception) {
                /*
                 * This catch is not designed to be a general-purpose exception handler, rather a last-resort to write to
                 * the logger if the application has failed to handle an exception thrown from a {@see RequestHandler}.
                 * Instead of relying on this handler, use {@see ExceptionHandler} and {@see ExceptionHandlerMiddleware}.
                 */
                // $response = $this->exceptionHandler->handleException($request, $exception);
                throw $exception;
            }
            $this->logger->debug('Response generated', [$response?->getBody()?->getContents()]);
            if ($response && !($response instanceof NullResponse)) {
                $this->driver->write($response);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function removeAttribute(string $name): void
    {
        unset($this->attributes[$name]);
    }

    /**
     * @param array<mixed, mixed> $payload
     * @phpstan-assert array<string, mixed> $payload
     */
    private static function assertStringKeyedArray(array $payload, string $message, int $code): void
    {
        foreach (array_keys($payload) as $key) {
            if (!is_string($key)) {
                throw new \RuntimeException($message, $code);
            }
        }
    }
}
