<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Command;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Command\CommandDispatcher;
use T3IDE\LanguageServer\Core\Command\CommandHandlerInterface;

final class CommandDispatcherTest extends TestCase
{
    public function testDispatchesRegisteredCommand(): void
    {
        $dispatcher = new CommandDispatcher(new class () implements CommandHandlerInterface {
            public function commandName(): string { return 'demo.command'; }
            public function execute(?array $arguments = null, ?\T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface $request = null): mixed
            {
                unset($request);
                return ['ok' => true, 'arguments' => $arguments];
            }
        });

        self::assertSame(['ok' => true, 'arguments' => ['x']], $dispatcher->dispatch('demo.command', ['x']));
        self::assertSame(['demo.command'], $dispatcher->commandNames());
    }

    public function testThrowsOnUnknownCommand(): void
    {
        $this->expectException(\RuntimeException::class);
        (new CommandDispatcher())->dispatch('missing.command');
    }
}
