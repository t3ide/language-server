<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\Core;

use Psr\EventDispatcher\EventDispatcherInterface;
use Revolt\EventLoop;
use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcNotificationMethod;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcRequestMethod;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\Event\Notifications\ExitEvent;
use T3IDE\LanguageServer\Event\WillShutdownEvent;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;

#[AsMethodHandler]
class ExitAndShutdownHandler
{
    use HandlerResponseTrait;

    private bool $shuttingDown = false;

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly int $gracePeriod = 0
    ) {
    }

    #[RpcRequestMethod(RequestMethods::SHUTDOWN_REQUEST, -1)]
    public function shutdown(ServerRequestInterface $request): ?ResponseInterface
    {
        if ($this->shuttingDown) {
            return $this->errorResponseWithRequest(
                $request,
                ErrorCode::InvalidRequest,
                'Server is already shutting down'
            );
        }
        $this->shuttingDown = true;
        $this->eventDispatcher->dispatch(new WillShutdownEvent($request));

        if ($this->gracePeriod > 0) {
            EventLoop::delay($this->gracePeriod / 1000, function () use ($request): void {
                $this->exit($request);
            });
        } else {
            EventLoop::queue(function () use ($request): void {
                $this->exit($request);
            });
        }

        return null;
    }

    public function exitEvent(ExitEvent $event): void
    {
        $this->exit($event->request);
    }

    #[RpcNotificationMethod(NotificationMethods::EXIT_NOTIFICATION, -1)]
    public function exit(ServerRequestInterface $request): void
    {
        $client = $request->getClient();
        $client->getDriver()->stop();
        $client->getConnection()->close();
    }
}
