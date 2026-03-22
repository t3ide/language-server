<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Client\Session;

use Psr\Log\LoggerInterface;
use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Request\RequestTracker;
use T3IDE\LanguageServer\Core\Workspace\Workspace;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionFactoryInterface;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServerProtocol\Enumeration\TraceValue;
use T3IDE\LanguageServerProtocol\Structure\ServerInfo;

class LspClientSessionFactory implements ClientSessionFactoryInterface
{
    public function __construct(protected readonly ?ServerInfo $serverInfo = null)
    {
    }

    public function createClientSession(
        RequestHandlerInterface $requestHandler,
        AbstractClientConnection $clientConnection,
        LoggerInterface $logger
    ): ClientSessionInterface {
        $client = new LspClientSession($requestHandler, $clientConnection, $logger);
        $client->setAttribute(LspClientAttributes::INITIALIZED, false);
        $client->setAttribute(LspClientAttributes::REQUEST_TRACKER, new RequestTracker());
        $client->setAttribute(LspClientAttributes::SERVER_INFO, $this->serverInfo);
        $client->setAttribute(LspClientAttributes::WORKSPACE, new Workspace($logger));
        $client->setAttribute(LspClientAttributes::TRACE_LEVEL, TraceValue::ValueOff);
        return $client;
    }
}
