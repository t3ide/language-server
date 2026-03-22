<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Util\Converter;

use T3IDE\LanguageServerProtocol\Structure\OptionalVersionedTextDocumentIdentifier;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentEdit;
use T3IDE\LanguageServerProtocol\Structure\TextEdit;
use T3IDE\LanguageServerProtocol\Structure\WorkspaceEdit;

/**
 * Builds workspace edits from grouped URI edits and versioned document edits.
 */
final class WorkspaceEditConverter
{
    /**
     * @param array<string, list<TextEdit>> $changesByUri
     */
    public static function fromChangesByUri(array $changesByUri): WorkspaceEdit
    {
        return new WorkspaceEdit($changesByUri);
    }

    /**
     * @param list<array{uri: string, version: int, edits: list<TextEdit>}> $documentEdits
     */
    public static function fromVersionedDocumentEdits(array $documentEdits): WorkspaceEdit
    {
        $converted = [];
        foreach ($documentEdits as $documentEdit) {
            $converted[] = new TextDocumentEdit(
                new OptionalVersionedTextDocumentIdentifier($documentEdit['version'], $documentEdit['uri']),
                $documentEdit['edits'],
            );
        }

        return new WorkspaceEdit(documentChanges: $converted);
    }
}
