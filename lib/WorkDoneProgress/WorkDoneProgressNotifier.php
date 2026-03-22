<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\Api\ClientApi;
use T3IDE\LanguageServer\JsonRpc\Client\Api\WorkDoneProgressClient;

final class WorkDoneProgressNotifier implements ProgressNotifier
{
    private readonly WorkDoneProgressClient $api;

    public function __construct(ClientApi $api)
    {
        $this->api = $api->progress();
    }

    /**
     * @return Future<null>
     */
    public function create(WorkDoneToken $token): Future
    {
        return $this->api->create($token);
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
        $this->api->begin($token, $title, $message, $percentage, $cancellable);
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
        $this->api->report($token, $message, $percentage, $cancellable);
    }

    public function end(WorkDoneToken $token, ?string $message = null): void
    {
        $this->api->end($token, $message);
    }
}
