<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Handler\Workspace;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Command\CommandDispatcher;
use T3IDE\LanguageServer\Core\Command\CommandHandlerInterface;
use T3IDE\LanguageServer\Handler\Workspace\CommandHandler;
use T3IDE\LanguageServerProtocol\Structure\ExecuteCommandParams;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

final class CommandHandlerTest extends TestCase
{
    public function testExecutesRegisteredCommand(): void
    {
        $dispatcher = new CommandDispatcher(new class () implements CommandHandlerInterface {
            public function commandName(): string { return 'demo.command'; }
            public function execute(?array $arguments = null, ?\T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface $request = null): mixed
            {
                unset($request);
                return implode(',', array_map(static fn ($argument): string => (string) $argument, $arguments ?? []));
            }
        });

        $request = $this->createMock(\T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface::class);
        self::assertSame('a,b', (new CommandHandler($dispatcher))->executeCommand(new ExecuteCommandParams('demo.command', ['a', 'b']), $request));
    }

    public function testRegistersExecuteCommandCapability(): void
    {
        $dispatcher = new CommandDispatcher(new class () implements CommandHandlerInterface {
            public function commandName(): string { return 'demo.command'; }
            public function execute(?array $arguments = null, ?\T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface $request = null): mixed { return null; }
        });

        $capabilities = new ServerCapabilities();
        (new CommandHandler($dispatcher))->registerCapabilities($capabilities);

        self::assertNotNull($capabilities->executeCommandProvider);
        self::assertSame(['demo.command'], $capabilities->executeCommandProvider->commands);
    }
}
