<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Request;

use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

interface RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface;
}
