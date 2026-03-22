<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler;

use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcherInterface;

interface RpcDispatcherAwareMethodHandlerInterface
{
    public function setRpcDispatcher(RpcDispatcherInterface $dispatcher): void;
}
