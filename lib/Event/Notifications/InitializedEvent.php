<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\InitializedParams;

readonly class InitializedEvent
{
    public function __construct(
        public InitializedParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
