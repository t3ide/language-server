<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Server;

use DateInterval;
use DateTimeImmutable;

/**
 * Mutable runtime statistics collector for language server sessions.
 */
final class ServerStats implements ServerStatsReaderInterface
{
    public function __construct(
        private readonly DateTimeImmutable $createdAt = new DateTimeImmutable(),
        private int $connectionCount = 0,
        private int $requestCount = 0,
    ) {
    }

    public function incrementConnectionCount(): void
    {
        $this->connectionCount++;
    }

    public function decrementConnectionCount(): void
    {
        $this->connectionCount = max(0, $this->connectionCount - 1);
    }

    public function incrementRequestCount(): void
    {
        $this->requestCount++;
    }

    public function uptime(): DateInterval
    {
        return $this->createdAt->diff(new DateTimeImmutable());
    }

    public function connectionCount(): int
    {
        return $this->connectionCount;
    }

    public function requestCount(): int
    {
        return $this->requestCount;
    }
}
