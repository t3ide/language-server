<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\Core;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcherInterface;
use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcRequestMethod;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\Core\Handler\RpcDispatcherAwareMethodHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\InitializeParams;
use T3IDE\LanguageServerProtocol\Structure\InitializeResult;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;
use T3IDE\LanguageServerProtocol\Structure\WorkspaceFoldersServerCapabilities;
use T3IDE\LanguageServerProtocol\Structure\WorkspaceOptions;

#[AsMethodHandler]
class InitializationHandler implements RpcDispatcherAwareMethodHandlerInterface
{
    use HandlerResponseTrait;

    protected ?RpcDispatcherInterface $dispatcher = null;

    public function setRpcDispatcher(RpcDispatcherInterface $dispatcher): void
    {
        $this->dispatcher = $dispatcher;
    }

    #[RpcRequestMethod(RequestMethods::INITIALIZE_REQUEST, -1)]
    public function initialize(
        InitializeParams $initializeParams,
        ServerRequestInterface $request
    ): InitializeResult {
        if (!$this->dispatcher) {
            throw new \RuntimeException('RpcDispatcher not set - setRpcDispatcher needs to be called before');
        }
        $request->getClient()->setAttribute(LspClientAttributes::INITIALIZE_PARAMS, $initializeParams);

        $capabilities = new ServerCapabilities();
        // If LSP supports workspaceFolders, this needs to be set in the corresponding handler
        // This seems to need to be set to make vscode-languageclient based extensions happy
        $capabilities->workspace = new WorkspaceOptions(
            new WorkspaceFoldersServerCapabilities(false, false)
        );
        $this->dispatcher->registerCapabilities($capabilities);
        return new InitializeResult($capabilities, $request->getClient()->getAttribute(LspClientAttributes::SERVER_INFO));
    }
}
