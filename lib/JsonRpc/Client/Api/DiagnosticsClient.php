<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\PublishDiagnosticsParams;

final class DiagnosticsClient
{
    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    /**
     * @param list<Diagnostic> $diagnostics
     */
    public function publishDiagnostics(string $uri, ?int $version, array $diagnostics): void
    {
        $this->client->notify(NotificationMethods::PUBLISH_DIAGNOSTICS_NOTIFICATION, new PublishDiagnosticsParams($uri, $diagnostics, $version));
    }
}
