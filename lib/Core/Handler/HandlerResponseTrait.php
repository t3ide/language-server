<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\Response;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ErrorCode;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseError;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseErrorMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;

trait HandlerResponseTrait
{
    protected function getMessageIdFromRequest(ServerRequestInterface $request): int|string|null
    {
        $message = $request->getMessage();
        if ($message instanceof RequestMessage) {
            return $message->id;
        }
        return null;
    }

    /**
     * @param array<mixed>|LspBaseStructure|null $result
     */
    protected function responseWithRequest(
        ServerRequestInterface $request,
        LspBaseStructure|array|null $result
    ): ResponseInterface {
        $id = $this->getMessageIdFromRequest($request);
        if ($id === null) {
            return $this->errorResponseWithRequest(
                $request,
                ErrorCode::InvalidRequest,
                'Request has now id so responding not possible'
            );
        }
        return $this->response($id, $result);
    }

    /**
     * @param array<mixed>|LspBaseStructure|null $result
     */
    protected function response(int|string $id, LspBaseStructure|array|null $result): ResponseInterface
    {
        return new Response(new ResponseMessage($id, $result));
    }

    protected function errorResponseWithRequest(
        ServerRequestInterface $request,
        ErrorCode|int $code,
        string $message,
        mixed $data = null
    ): ResponseInterface {
        return $this->errorResponse($this->getMessageIdFromRequest($request), $code, $message, $data);
    }

    protected function errorResponse(
        int|string|null $id,
        ErrorCode|int $code,
        string $message,
        mixed $data = null
    ): ResponseInterface {
        return new Response(new ResponseErrorMessage($id, new ResponseError($code, $message, $data)));
    }
}
