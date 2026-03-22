<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\Api\ClientApi;
use T3IDE\LanguageServerProtocol\Structure\ClientCapabilities;

final class ClientCapabilityDependentProgressNotifier implements ProgressNotifier
{
    private ProgressNotifier $notifier;

    public function __construct(ClientApi $api, ClientCapabilities $capabilities)
    {
        $this->notifier = $this->createNotifier($api, $capabilities);
    }

    /**
     * @inheritDoc
     */
    public function create(WorkDoneToken $token): Future
    {
        return $this->notifier->create($token);
    }

    /**
     * @inheritDoc
     */
    public function begin(
        WorkDoneToken $token,
        string $title,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
        $this->notifier->begin($token, $title, $message, $percentage, $cancellable);
    }

    /**
     * @inheritDoc
     */
    public function report(
        WorkDoneToken $token,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
        $this->notifier->report($token, $message, $percentage, $cancellable);
    }

    public function end(WorkDoneToken $token, ?string $message = null): void
    {
        $this->notifier->end($token, $message);
    }

    private function createNotifier(ClientApi $api, ClientCapabilities $capabilities): ProgressNotifier
    {
        if ($capabilities->window->workDoneProgress ?? false) {
            return new WorkDoneProgressNotifier($api);
        }

        return new MessageProgressNotifier($api);
    }
}
