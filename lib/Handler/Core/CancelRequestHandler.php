<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\Core;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcNotificationMethod;
use T3IDE\LanguageServer\Core\Request\RequestTracker;
use T3IDE\LanguageServer\Event\Notifications\CancelEvent;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\CancelParams;

#[AsMethodHandler]
class CancelRequestHandler
{
    public function cancelRequestEvent(CancelEvent $event): void
    {
        $this->cancelRequest($event->parameter, $event->request);
    }

    #[RpcNotificationMethod(NotificationMethods::CANCEL_NOTIFICATION, -1)]
    public function cancelRequest(
        CancelParams $cancelParams,
        ServerRequestInterface $request
    ): void {
        /** @var RequestTracker $requestTracker */
        $requestTracker = $request->getClient()->getAttribute(LspClientAttributes::REQUEST_TRACKER);
        $requestTracker->cancel($cancelParams->id);
    }
}
