<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Middleware;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Constants\LspRequestAttributes;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;

class InitializationConditions implements MiddlewareInterface
{
    use HandlerResponseTrait;

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $message = $request->getMessage();
        if (
            $message instanceof NotificationMessage &&
            $message->method === NotificationMethods::INITIALIZED_NOTIFICATION
        ) {
            $request->getClient()->setAttribute(LspClientAttributes::INITIALIZED, true);
        }
        if (!$message instanceof RequestMessage) {
            return $handler->handle($request);
        }

        $initialized = $request->getClient()->getAttribute(LspClientAttributes::INITIALIZED);

        if (!$initialized && !$request->getAttribute(LspRequestAttributes::INITIALIZED) && $message->method !== 'initialize') {
            return $this->errorResponseWithRequest($request, ErrorCode::ServerNotInitialized, 'Server not initialized');
        }
        if ($initialized && $message->method === 'initialize') {
            return $this->errorResponseWithRequest($request, ErrorCode::InternalError, 'Server already initialized');
        }

        return $handler->handle($request->withAttribute(LspRequestAttributes::INITIALIZED, $initialized));
    }
}
