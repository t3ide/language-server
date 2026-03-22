<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Request;

use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;

final class ClosureRequestHandler implements RequestHandlerInterface
{
    /**
     * @param \Closure(ServerRequestInterface):ResponseInterface $closure closure accepting an {@see ServerRequestInterface} object as the first
     *                                                                    argument and returning an instance of {@see ResponseInterface}
     */
    public function __construct(private readonly \Closure $closure)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return ($this->closure)($request);
    }
}
