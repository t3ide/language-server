<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\SetTraceParams;

readonly class SetTraceEvent
{
    public function __construct(
        public SetTraceParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
