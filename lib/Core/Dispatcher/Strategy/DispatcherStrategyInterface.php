<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Dispatcher\Strategy;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

interface DispatcherStrategyInterface
{
    public function addHandlerMethod(string $method, object $handler, string $handlerMethod, int $priority = 0): void;
    public function handle(ServerRequestInterface $request): ResponseInterface;

    /**
     * @return list<object>
     */
    public function getHandlers(): array;
}
