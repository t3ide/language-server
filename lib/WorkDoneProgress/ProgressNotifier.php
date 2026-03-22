<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;

interface ProgressNotifier
{
    /**
     * @return Future<LspBaseStructure|ResponseMessage|null>
     */
    public function create(WorkDoneToken $token): Future;

    /**
     * @param int|null $percentage Percentage comprised between 0 and 100
     */
    public function begin(
        WorkDoneToken $token,
        string $title,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void;

    /**
     * @param int|null $percentage Percentage comprised between 0 and 100
     */
    public function report(
        WorkDoneToken $token,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void;

    public function end(WorkDoneToken $token, ?string $message = null): void;
}
