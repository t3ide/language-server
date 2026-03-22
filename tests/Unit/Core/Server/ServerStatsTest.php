<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Server;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Server\ServerStats;

final class ServerStatsTest extends TestCase
{
    public function testTracksConnectionAndRequestCounts(): void
    {
        $stats = new ServerStats();
        $stats->incrementConnectionCount();
        $stats->incrementRequestCount();
        $stats->incrementRequestCount();
        $stats->decrementConnectionCount();

        self::assertSame(0, $stats->connectionCount());
        self::assertSame(2, $stats->requestCount());
    }
}
