<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Server;

use DateInterval;

/**
 * Read-only server runtime statistics.
 */
interface ServerStatsReaderInterface
{
    public function uptime(): DateInterval;

    public function connectionCount(): int;

    public function requestCount(): int;
}
