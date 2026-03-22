<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Command;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

/**
 * Dispatches executeCommand requests to registered command handlers.
 */
final class CommandDispatcher
{
    /**
     * @var array<string, CommandHandlerInterface>
     */
    private array $handlers = [];

    public function __construct(CommandHandlerInterface ...$handlers)
    {
        foreach ($handlers as $handler) {
            $this->handlers[$handler->commandName()] = $handler;
        }
    }

    /**
     * @return list<string>
     */
    public function commandNames(): array
    {
        return array_keys($this->handlers);
    }

    /**
     * @param list<mixed>|null $arguments
     */
    public function dispatch(string $command, ?array $arguments = null, ?ServerRequestInterface $request = null): mixed
    {
        $handler = $this->handlers[$command] ?? null;
        if (!$handler instanceof CommandHandlerInterface) {
            throw new \RuntimeException(sprintf('Unknown command "%s"', $command));
        }

        return $handler->execute($arguments, $request);
    }
}
