<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\Api\ClientApi;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;

final class MessageProgressNotifier implements ProgressNotifier
{
    private ClientApi $api;

    public function __construct(ClientApi $api)
    {
        $this->api = $api;
    }

    /**
     * @inheritDoc
     */
    public function create(WorkDoneToken $token): Future
    {
        return Future::complete(new ResponseMessage(
            $token->__toString(),
            null,
        ));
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
        $this->api->window()->showInfo($message ?? '');
    }

    /**
     * @inheritDoc
     */
    public function report(WorkDoneToken $token, ?string $message = null, ?int $percentage = null, ?bool $cancellable = null): void
    {
        $this->api->window()->showInfo(sprintf('%s - %d%%', $message, $percentage));
    }

    public function end(WorkDoneToken $token, ?string $message = null): void
    {
        $this->api->window()->showInfo($message ?? '');
    }
}
