<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

readonly class ExitEvent
{
    public function __construct(
        public ServerRequestInterface $request,
    ) {
    }
}
