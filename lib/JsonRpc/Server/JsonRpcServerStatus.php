<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Server;

enum JsonRpcServerStatus
{
    case Starting;
    case Started;
    case Stopping;
    case Stopped;

    public function getLabel(): string
    {
        return match ($this) {
            self::Starting => 'Starting',
            self::Started => 'Started',
            self::Stopping => 'Stopping',
            self::Stopped => 'Stopped',
        };
    }
}
