<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Session;

use Psr\Log\LoggerInterface;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;

interface ClientSessionFactoryInterface
{
    public function createClientSession(
        RequestHandlerInterface $requestHandler,
        AbstractClientConnection $clientConnection,
        LoggerInterface $logger
    ): ClientSessionInterface;
}
