<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\Telemetry;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

readonly class TelemetryEventEvent
{
    public function __construct(
        public mixed $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
