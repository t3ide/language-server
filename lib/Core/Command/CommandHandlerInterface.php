<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Command;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

/**
 * Defines a named command that can be executed through workspace/executeCommand.
 */
interface CommandHandlerInterface
{
    public function commandName(): string;

    /**
     * @param list<mixed>|null $arguments
     */
    public function execute(?array $arguments = null, ?ServerRequestInterface $request = null): mixed;
}
