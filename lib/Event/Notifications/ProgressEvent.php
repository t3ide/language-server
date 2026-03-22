<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\ProgressParams;

readonly class ProgressEvent
{
    public function __construct(
        public ProgressParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
