<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\Window\WorkDoneProgress;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\WorkDoneProgressCancelParams;

readonly class WorkDoneProgressCancelEvent
{
    public function __construct(
        public WorkDoneProgressCancelParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
