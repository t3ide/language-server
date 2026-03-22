<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Dispatcher\Strategy;

use Amp\CancelledException;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServerProtocol\Notification\NotificationDefinitions;
use T3IDE\LanguageServerProtocol\Request\RequestDefinitions;
use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;
use T3IDE\LanguageServerProtocol\Utility\Deserializer;

use function Amp\async;

/**
 * @phpstan-type RequestMapping array{callable: \Closure(mixed, ServerRequestInterface): mixed, handler: object, priority: int}
 * @phpstan-type MethodDefinition array{params?: class-string|null}
 */
class CallableStrategy implements DispatcherStrategyInterface
{
    use HandlerResponseTrait;

    /**
     * @var array<string, RequestMapping>
     */
    private array $methodMapping = [];

    private readonly string $definitionsClass;
    private readonly bool $returnErrorIfHandlerNotFound;

    public function __construct(protected readonly string $expectedMessageClass)
    {
        if ($expectedMessageClass === NotificationMessage::class) {
            $this->definitionsClass = NotificationDefinitions::class;
            $this->returnErrorIfHandlerNotFound = false;
        } else {
            $this->definitionsClass = RequestDefinitions::class;
            $this->returnErrorIfHandlerNotFound = true;
        }
    }

    public function addHandlerMethod(string $method, object $handler, string $handlerMethod, int $priority = 0): void
    {
        if (
            !isset($this->methodMapping[$method]) ||
                $this->methodMapping[$method]['priority'] < $priority
        ) {
            $this->methodMapping[$method] = [
                'callable' => static fn(mixed $params, ServerRequestInterface $request): mixed => $handler->{$handlerMethod}($params, $request),
                'handler' => $handler,
                'priority' => $priority,
            ];
        }
    }

    public function getHandlers(): array
    {
        $ret = [];
        foreach ($this->methodMapping as $method => $handlerConfiguration) {
            if (!in_array($handlerConfiguration['handler'], $ret, true)) {
                $ret[] = $handlerConfiguration['handler'];
            }
        }
        return $ret;
    }

    /**
     * @return MethodDefinition|null
     */
    private function getMethodDefinition(string $method): ?array
    {
        /** @var array<string, MethodDefinition> $definitions */
        $definitions = constant($this->definitionsClass . '::REQUESTS_MAPPING');
        return $definitions[$method] ?? null;
    }

    private function errorIfFound(
        NotificationMessage|RequestMessage $message,
        ErrorCode $errorCode,
        string $errorMessage
    ): ResponseInterface {
        if (!$this->returnErrorIfHandlerNotFound || $message instanceof NotificationMessage) {
            return new NullResponse();
        }
        return $this->errorResponse($message->id, $errorCode, $errorMessage);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        /** @var NotificationMessage|RequestMessage $message */
        $message = $request->getMessage();
        $handler = $this->methodMapping[$message->method] ?? null;

        if (!$handler) {
            return $this->errorIfFound($message, ErrorCode::MethodNotFound, 'Method not found');
        }
        $methodDefinition = $this->getMethodDefinition($message->method);
        if (!$methodDefinition || !isset($methodDefinition['params'])) {
            return $this->errorIfFound($message, ErrorCode::InternalError, 'Method not defined');
        }
        try {
            $callable = $handler['callable'];
            $params = $message->params;
            if (is_array($params)) {
                self::assertStringKeyedArray($params);
                $params = Deserializer::tryFromArray($methodDefinition['params'], $params, true);
            }
            $result = async($callable, $params, $request)->await($request->getCancellation());
        } catch (CancelledException) {
            return new NullResponse();
        }

        if ($request->getCancellation()?->isRequested()) {
            return new NullResponse();
        }

        if ($message instanceof NotificationMessage) {
            return new NullResponse();
        }

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        if (!$result instanceof LspBaseStructure && !is_array($result) && $result !== null) {
            throw new \RuntimeException('RPC handlers must return a response, array, LSP structure or null');
        }

        return $this->response($message->id, $result);
    }

    /**
     * @param array<mixed, mixed> $params
     * @phpstan-assert array<string, mixed> $params
     */
    private static function assertStringKeyedArray(array $params): void
    {
        foreach (array_keys($params) as $key) {
            if (!is_string($key)) {
                throw new \RuntimeException('RPC params payload must be an object-like array with string keys');
            }
        }
    }
}
