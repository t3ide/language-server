<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\Core;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcNotificationMethod;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\SetTraceParams;

/**
 * Updates the per-session trace level requested by the client.
 */
#[AsMethodHandler]
final class SetTraceHandler
{
    #[RpcNotificationMethod(NotificationMethods::SET_TRACE_NOTIFICATION, -1)]
    public function setTrace(SetTraceParams $params, ServerRequestInterface $request): void
    {
        $request->getClient()->setAttribute(LspClientAttributes::TRACE_LEVEL, $params->value);
    }
}
