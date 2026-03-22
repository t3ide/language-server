<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Request;

use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

interface MiddlewareInterface
{
    /**
     * Process an incoming server request.
     *
     * Processes an incoming server request in order to produce a response.
     * If unable to produce the response itself, it may delegate to the provided
     * request handler to do so.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface;
}
