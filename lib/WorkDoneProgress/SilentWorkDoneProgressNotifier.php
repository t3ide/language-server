<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;

class SilentWorkDoneProgressNotifier implements ProgressNotifier
{
    public function create(WorkDoneToken $token): Future
    {
        // yield a response _as if_ a message were sent to the client to start
        // the progress.
        return Future::complete(new ResponseMessage(
            $token->__toString(),
            null,
        ));
    }

    public function begin(
        WorkDoneToken $token,
        string $title,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
    }

    public function report(
        WorkDoneToken $token,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
    }

    public function end(
        WorkDoneToken $token,
        ?string $message = null
    ): void {
    }
}
