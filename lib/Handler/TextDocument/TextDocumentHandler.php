<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Handler\TextDocument;

use T3IDE\LanguageServer\Core\Handler\Attribute\AsMethodHandler;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcNotificationMethod;
use T3IDE\LanguageServer\Core\Handler\CanRegisterCapabilitiesInterface;
use T3IDE\LanguageServer\Core\Handler\HandlerResponseTrait;
use T3IDE\LanguageServer\Core\Workspace\TextDocumentChangeApplier;
use T3IDE\LanguageServer\Core\Workspace\WorkspaceAwareRequestTrait;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidChangeTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidCloseTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidOpenTextDocumentEvent;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Enumeration\TextDocumentSyncKind;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Structure\DidChangeTextDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\DidCloseTextDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\DidOpenTextDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

/**
 * Handles text document lifecycle notifications and keeps the in-memory workspace synchronized.
 */
#[AsMethodHandler]
class TextDocumentHandler implements CanRegisterCapabilitiesInterface
{
    use HandlerResponseTrait;
    use WorkspaceAwareRequestTrait;

    public function __construct(private readonly TextDocumentChangeApplier $changeApplier = new TextDocumentChangeApplier())
    {
    }

    public function didOpenEvent(DidOpenTextDocumentEvent $event): void
    {
        $this->didOpen($event->parameter, $event->request);
    }

    public function didChangeEvent(DidChangeTextDocumentEvent $event): void
    {
        $this->didChange($event->parameter, $event->request);
    }

    public function didCloseEvent(DidCloseTextDocumentEvent $event): void
    {
        $this->didClose($event->parameter, $event->request);
    }

    #[RpcNotificationMethod(NotificationMethods::DID_OPEN_TEXT_DOCUMENT_NOTIFICATION, -1)]
    public function didOpen(
        DidOpenTextDocumentParams $didOpenTextDocumentParams,
        ServerRequestInterface $request
    ): void {
        $this->getWorkspace($request)?->open($didOpenTextDocumentParams->textDocument);
    }

    #[RpcNotificationMethod(NotificationMethods::DID_CHANGE_TEXT_DOCUMENT_NOTIFICATION, -1)]
    public function didChange(
        DidChangeTextDocumentParams $didChangeTextDocumentParams,
        ServerRequestInterface $request
    ): void {
        $workspace = $this->getWorkspace($request);
        if (!$workspace) {
            return;
        }

        $currentText = $workspace->get($didChangeTextDocumentParams->textDocument->uri)->text;
        $updatedText = $this->changeApplier->apply($currentText, $didChangeTextDocumentParams->contentChanges);
        $workspace->update($didChangeTextDocumentParams->textDocument, $updatedText);
    }

    #[RpcNotificationMethod(NotificationMethods::DID_CLOSE_TEXT_DOCUMENT_NOTIFICATION, -1)]
    public function didClose(
        DidCloseTextDocumentParams $didCloseTextDocumentParams,
        ServerRequestInterface $request
    ): void {
        $this->getWorkspace($request)?->remove($didCloseTextDocumentParams->textDocument);
    }

    public function registerCapabilities(ServerCapabilities $serverCapabilities): void
    {
        $serverCapabilities->textDocumentSync = TextDocumentSyncKind::KindIncremental;
    }
}
