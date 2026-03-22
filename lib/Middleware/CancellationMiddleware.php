<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Middleware;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Request\RequestTracker;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;

class CancellationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $requestTracker = null;
        $message = $request->getMessage();
        // Only requests are cancellable
        if ($message instanceof RequestMessage) {
            /** @var ?RequestTracker $requestTracker */
            $requestTracker = $request->getClient()->getAttribute(LspClientAttributes::REQUEST_TRACKER);
            if ($requestTracker) {
                $request = $request->withCancellation($requestTracker->createSource($message->id));
            }
        }
        $response = $handler->handle($request);
        if ($requestTracker && $message instanceof RequestMessage) {
            $requestTracker->remove($message->id);
        }
        return $response;
    }
}
