<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Dispatcher;

use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

interface RpcDispatcherInterface
{
    /**
     * @return list<object>
     */
    public function getHandlers(): array;

    public function registerCapabilities(ServerCapabilities $serverCapabilities): void;
}
