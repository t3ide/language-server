<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Dispatcher;

use T3IDE\LanguageServer\Core\Dispatcher\Strategy\DispatcherStrategyInterface;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcMethod;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcNotificationMethod;
use T3IDE\LanguageServer\Core\Handler\CanRegisterCapabilitiesInterface;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\Core\Handler\RpcDispatcherAwareMethodHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

/**
 * @phpstan-type RequestMapping array{callable: callable, priority: int}
 */
class RpcDispatcher implements RpcDispatcherInterface, RequestHandlerInterface
{
    use HandlerResponseTrait;

    public function __construct(
        private readonly DispatcherStrategyInterface $requestStrategy,
        private readonly DispatcherStrategyInterface $notificationStrategy
    ) {
    }

    public function addHandler(object $handler): self
    {
        if ($handler instanceof RpcDispatcherAwareMethodHandlerInterface) {
            $handler->setRpcDispatcher($this);
        }

        $reflection = new \ReflectionClass($handler);

        foreach ($reflection->getMethods() as $method) {
            $attributes = $method->getAttributes(RpcMethod::class, \ReflectionAttribute::IS_INSTANCEOF);
            foreach ($attributes as $attribute) {
                $attributeInstance = $attribute->newInstance();
                $this->addHandlerMethod(
                    $attributeInstance->method,
                    $handler,
                    $method->getName(),
                    $attributeInstance->priority,
                    $attributeInstance instanceof RpcNotificationMethod
                );
            }
        }
        return $this;
    }

    public function addHandlerMethod(
        string $method,
        object $handler,
        string $handlerMethod,
        int $priority = 0,
        ?bool $isNotification = null
    ): void {
        if ($handler instanceof RpcDispatcherAwareMethodHandlerInterface) {
            $handler->setRpcDispatcher($this);
        }

        if ($isNotification) {
            $this->notificationStrategy->addHandlerMethod($method, $handler, $handlerMethod, $priority);
        } else {
            $this->requestStrategy->addHandlerMethod($method, $handler, $handlerMethod, $priority);
        }
    }

    public function getHandlers(): array
    {
        return array_merge($this->requestStrategy->getHandlers(), $this->notificationStrategy->getHandlers());
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $message = $request->getMessage();
        if (!($message instanceof RequestMessage) && !($message instanceof NotificationMessage)) {
            return new NullResponse();
        }
        $strategy = $message instanceof NotificationMessage ? $this->notificationStrategy : $this->requestStrategy;
        return $strategy->handle($request);
    }

    public function registerCapabilities(ServerCapabilities $serverCapabilities): void
    {
        foreach ($this->getHandlers() as $handler) {
            if ($handler instanceof CanRegisterCapabilitiesInterface) {
                $handler->registerCapabilities($serverCapabilities);
            }
        }
    }
}
