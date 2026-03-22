<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Integration\Handler\TextDocument;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Core\Workspace\Workspace;
use T3IDE\LanguageServer\Handler\TextDocument\TextDocumentHandler;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\Tests\Integration\Support\IntegrationTestCase;
use T3IDE\LanguageServerProtocol\Structure\DidChangeTextDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\DidOpenTextDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\Position;
use T3IDE\LanguageServerProtocol\Structure\Range;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentContentChangePartial;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;
use T3IDE\LanguageServerProtocol\Structure\VersionedTextDocumentIdentifier;

final class TextDocumentHandlerIntegrationTest extends IntegrationTestCase
{
    public function testDidChangeAppliesIncrementalChanges(): void
    {
        $workspace = new Workspace();
        $handler = new TextDocumentHandler();

        $openParams = new DidOpenTextDocumentParams(new TextDocumentItem('file:///test.php', 'php', 1, 'hello world'));
        $openRequest = $this->createRequest(new NotificationMessage('textDocument/didOpen', [
            'textDocument' => [
                'uri' => 'file:///test.php',
                'languageId' => 'php',
                'version' => 1,
                'text' => 'hello world',
            ],
        ]), [LspClientAttributes::WORKSPACE => $workspace]);
        $handler->didOpen($openParams, $openRequest);

        $changeParams = new DidChangeTextDocumentParams(
            new VersionedTextDocumentIdentifier(2, 'file:///test.php'),
            [new TextDocumentContentChangePartial(new Range(new Position(0, 6), new Position(0, 11)), 'php')],
        );
        $changeRequest = $this->createRequest(new NotificationMessage('textDocument/didChange', [
            'textDocument' => ['version' => 2, 'uri' => 'file:///test.php'],
            'contentChanges' => [[
                'range' => [
                    'start' => ['line' => 0, 'character' => 6],
                    'end' => ['line' => 0, 'character' => 11],
                ],
                'text' => 'php',
            ]],
        ]), [LspClientAttributes::WORKSPACE => $workspace]);

        $handler->didChange($changeParams, $changeRequest);

        self::assertSame('hello php', $workspace->get('file:///test.php')->text);
        self::assertSame(2, $workspace->get('file:///test.php')->version);
    }
}
