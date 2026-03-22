<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\CancelParams;

final class ClientApi
{
    private ?CapabilityClient $capabilityClient = null;
    private ?WindowClient $windowClient = null;
    private ?WorkspaceClient $workspaceClient = null;
    private ?DiagnosticsClient $diagnosticsClient = null;
    private ?WorkDoneProgressClient $workDoneProgressClient = null;

    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    public function capabilities(): CapabilityClient
    {
        return $this->capabilityClient ??= new CapabilityClient($this->client);
    }

    public function window(): WindowClient
    {
        return $this->windowClient ??= new WindowClient($this->client);
    }

    public function workspace(): WorkspaceClient
    {
        return $this->workspaceClient ??= new WorkspaceClient($this->client);
    }

    public function diagnostics(): DiagnosticsClient
    {
        return $this->diagnosticsClient ??= new DiagnosticsClient($this->client);
    }

    public function progress(): WorkDoneProgressClient
    {
        return $this->workDoneProgressClient ??= new WorkDoneProgressClient($this->client);
    }

    public function cancelRequest(int|string $id): void
    {
        $this->client->notify(NotificationMethods::CANCEL_NOTIFICATION, new CancelParams($id));
    }

    /**
     * @param array<array-key, mixed> $event
     */
    public function telemetryEvent(array $event): void
    {
        $this->client->notify(NotificationMethods::TELEMETRY_EVENT_NOTIFICATION, $event);
    }
}
