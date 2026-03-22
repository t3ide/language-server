<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Middleware;

use T3IDE\LanguageServer\Core\Constants\LspRequestAttributes;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServerProtocol\Notification\NotificationDefinitions;
use T3IDE\LanguageServerProtocol\Request\RequestDefinitions;

class ExitAndShutdown implements MiddlewareInterface
{
    private const METHODS = [
        RequestDefinitions::SHUTDOWN_REQUEST['method'],
        NotificationDefinitions::EXIT_NOTIFICATION['method'],
    ];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $message = $request->getMessage();
        if ($message instanceof RequestMessage || $message instanceof NotificationMessage) {
            if (in_array($message->method, self::METHODS)) {
                return $handler->handle($request->withAttribute(LspRequestAttributes::INITIALIZED, true));
            }
        }
        return $handler->handle($request);
    }
}
