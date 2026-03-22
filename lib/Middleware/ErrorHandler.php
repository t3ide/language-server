<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Middleware;

use Amp\CancelledException;
use Psr\Log\LoggerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\MiddlewareInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\NullResponse;
use T3IDE\LanguageServer\JsonRpc\Response\Response;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseError;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;

class ErrorHandler implements MiddlewareInterface
{
    protected ?LoggerInterface $logger;

    public function __construct(?LoggerInterface $logger = null)
    {
        $this->logger = $logger;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            $response = $handler->handle($request);
        } catch (CancelledException) {
            $message = $request->getMessage();
            if (!($message instanceof RequestMessage)) {
                return new NullResponse();
            }
            return new Response(
                new ResponseErrorMessage(
                    $message->id,
                    new ResponseError(ErrorCode::RequestCancelled, 'Request cancelled')
                )
            );
        } catch (\Throwable $error) {
            $message = sprintf('Exception [%s] %s', get_class($error), $error->getMessage());
            $this->logger?->error(sprintf(
                'Error when handling "%s" (%s): %s',
                get_class($request),
                json_encode($request),
                $message
            ));

            $requestMessage = $request->getMessage();
            if (!($requestMessage instanceof RequestMessage)) {
                return new NullResponse();
            }

            return new Response(new ResponseErrorMessage(
                $requestMessage->id,
                new ResponseError(
                    $this->resolveErrorCode($error),
                    sprintf('%s at %s#%s', $message, $error->getFile(), $error->getLine()),
                    $error->getTraceAsString()
                )
            ));
        }

        return $response;
    }

    private function resolveErrorCode(\Throwable $error): ErrorCode
    {
        // if ($error instanceof HandlerNotFound) {
        //     return ErrorCodes::MethodNotFound;
        // }

        return ErrorCode::InternalError;
    }
}
