<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Dispatcher\Strategy;

use Psr\EventDispatcher\EventDispatcherInterface;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\Event\Notifications\LspEventMappings;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServerProtocol\Notification\NotificationDefinitions;
use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;
use T3IDE\LanguageServerProtocol\Utility\Deserializer;

class EventStrategy implements DispatcherStrategyInterface
{
    use HandlerResponseTrait;

    /**
     * @var list<object>
     */
    private array $handlers = [];

    public function __construct(private readonly EventDispatcherInterface $eventDispatcher)
    {
    }

    public function addHandlerMethod(string $method, object $handler, string $handlerMethod, int $priority = 0): void
    {
        if (!in_array($handler, $this->handlers, true)) {
            $this->handlers[] = $handler;
        }
    }

    public function getHandlers(): array
    {
        return $this->handlers;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $message = $request->getMessage();
        if (!$message instanceof NotificationMessage) {
            throw new \RuntimeException(self::class . ' can only handle notification messages');
        }

        $methodDefinition = NotificationDefinitions::REQUESTS_MAPPING[$message->method] ?? null;
        $eventClassName = LspEventMappings::MAPPING[$message->method] ?? null;
        if (!$eventClassName || !$methodDefinition) {
            return new NullResponse();
        }
        $parameters = ['request' => $request];
        if (property_exists($eventClassName, 'parameter') && isset($methodDefinition['params'])) {
            /** @var class-string<LspBaseStructure> $parameterClass */
            $parameterClass = $methodDefinition['params'];
            $parameters['parameter'] = $message->params;
            if (is_array($message->params)) {
                $parameters['parameter'] = Deserializer::fromArray($parameterClass, $message->params, true);
            }
        }

        /* @phpstan-ignore-next-line */
        $this->eventDispatcher->dispatch(new $eventClassName(...$parameters));

        return new NullResponse();
    }
}
