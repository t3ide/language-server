<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Server;

use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;

interface JsonRpcServerInterface
{
    public function start(RequestHandlerInterface $requestHandler): void;

    public function stop(): void;

    /**
     * @param \Closure(JsonRpcServerInterface):void $onStart
     */
    public function onStart(\Closure $onStart): void;

    /**
     * @param \Closure(JsonRpcServerInterface):void $onStop
     */
    public function onStop(\Closure $onStop): void;

    public function getStatus(): JsonRpcServerStatus;
}
