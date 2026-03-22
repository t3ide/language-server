<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Service;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Service\ServiceInterface;
use T3IDE\LanguageServer\Core\Service\ServiceManager;

final class ServiceManagerTest extends TestCase
{
    public function testStartsStopsAndListsServices(): void
    {
        $service = new class () implements ServiceInterface {
            private bool $running = false;
            public function name(): string { return 'demo'; }
            public function start(): void { $this->running = true; }
            public function stop(): void { $this->running = false; }
            public function isRunning(): bool { return $this->running; }
        };

        $manager = new ServiceManager($service);
        $manager->start('demo');
        self::assertSame(['demo'], $manager->runningServices());
        $manager->stop('demo');
        self::assertSame([], $manager->runningServices());
    }
}
