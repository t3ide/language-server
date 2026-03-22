<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\Workspace;

use T3IDE\LanguageServer\Core\Command\CommandDispatcher;
use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcRequestMethod;
use T3IDE\LanguageServer\Core\Handler\CanRegisterCapabilitiesInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\ExecuteCommandOptions;
use T3IDE\LanguageServerProtocol\Structure\ExecuteCommandParams;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

/**
 * Handles workspace/executeCommand requests and exposes command capabilities.
 */
#[AsMethodHandler]
final class CommandHandler implements CanRegisterCapabilitiesInterface
{
    public function __construct(private readonly CommandDispatcher $dispatcher)
    {
    }

    #[RpcRequestMethod(RequestMethods::EXECUTE_COMMAND_REQUEST)]
    public function executeCommand(ExecuteCommandParams $params, ServerRequestInterface $request): mixed
    {
        return $this->dispatcher->dispatch($params->command, $params->arguments, $request);
    }

    public function registerCapabilities(ServerCapabilities $serverCapabilities): void
    {
        $serverCapabilities->executeCommandProvider = new ExecuteCommandOptions($this->dispatcher->commandNames());
    }
}
