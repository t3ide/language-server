<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications;

use T3IDE\LanguageServer\Event\Notifications\NotebookDocument\DidChangeNotebookDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\NotebookDocument\DidCloseNotebookDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\NotebookDocument\DidOpenNotebookDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\NotebookDocument\DidSaveNotebookDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\Telemetry\TelemetryEventEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidChangeTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidCloseTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidOpenTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\DidSaveTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\PublishDiagnosticsEvent;
use T3IDE\LanguageServer\Event\Notifications\TextDocument\WillSaveTextDocumentEvent;
use T3IDE\LanguageServer\Event\Notifications\Window\LogMessageEvent;
use T3IDE\LanguageServer\Event\Notifications\Window\ShowMessageEvent;
use T3IDE\LanguageServer\Event\Notifications\Window\WorkDoneProgress\WorkDoneProgressCancelEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidChangeConfigurationEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidChangeWatchedFilesEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidChangeWorkspaceFoldersEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidCreateFilesEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidDeleteFilesEvent;
use T3IDE\LanguageServer\Event\Notifications\Workspace\DidRenameFilesEvent;

class LspEventMappings
{
    public const MAPPING = [
        'exit' => ExitEvent::class,
        'initialized' => InitializedEvent::class,
        '$/cancelRequest' => CancelEvent::class,
        '$/logTrace' => LogTraceEvent::class,
        '$/progress' => ProgressEvent::class,
        '$/setTrace' => SetTraceEvent::class,
        'notebookDocument/didChange' => DidChangeNotebookDocumentEvent::class,
        'notebookDocument/didClose' => DidCloseNotebookDocumentEvent::class,
        'notebookDocument/didOpen' => DidOpenNotebookDocumentEvent::class,
        'notebookDocument/didSave' => DidSaveNotebookDocumentEvent::class,
        'telemetry/event' => TelemetryEventEvent::class,
        'textDocument/didChange' => DidChangeTextDocumentEvent::class,
        'textDocument/didClose' => DidCloseTextDocumentEvent::class,
        'textDocument/didOpen' => DidOpenTextDocumentEvent::class,
        'textDocument/didSave' => DidSaveTextDocumentEvent::class,
        'textDocument/publishDiagnostics' => PublishDiagnosticsEvent::class,
        'textDocument/willSave' => WillSaveTextDocumentEvent::class,
        'window/logMessage' => LogMessageEvent::class,
        'window/showMessage' => ShowMessageEvent::class,
        'window/workDoneProgress/cancel' => WorkDoneProgressCancelEvent::class,
        'workspace/didChangeConfiguration' => DidChangeConfigurationEvent::class,
        'workspace/didChangeWatchedFiles' => DidChangeWatchedFilesEvent::class,
        'workspace/didChangeWorkspaceFolders' => DidChangeWorkspaceFoldersEvent::class,
        'workspace/didCreateFiles' => DidCreateFilesEvent::class,
        'workspace/didDeleteFiles' => DidDeleteFilesEvent::class,
        'workspace/didRenameFiles' => DidRenameFilesEvent::class,
    ];
}
