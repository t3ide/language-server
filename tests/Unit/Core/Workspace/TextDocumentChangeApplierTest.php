<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Workspace;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Workspace\TextDocumentChangeApplier;
use T3IDE\LanguageServerProtocol\Structure\Position;
use T3IDE\LanguageServerProtocol\Structure\Range;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentContentChangePartial;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentContentChangeWholeDocument;

final class TextDocumentChangeApplierTest extends TestCase
{
    public function testAppliesWholeDocumentChange(): void
    {
        $applier = new TextDocumentChangeApplier();
        self::assertSame('new', $applier->apply('old', [new TextDocumentContentChangeWholeDocument('new')]));
    }

    public function testAppliesIncrementalChange(): void
    {
        $applier = new TextDocumentChangeApplier();
        $result = $applier->apply('hello world', [
            new TextDocumentContentChangePartial(new Range(new Position(0, 6), new Position(0, 11)), 'php'),
        ]);

        self::assertSame('hello php', $result);
    }

    public function testAppliesMultipleChangesInOrder(): void
    {
        $applier = new TextDocumentChangeApplier();
        $result = $applier->apply('abc', [
            new TextDocumentContentChangePartial(new Range(new Position(0, 1), new Position(0, 2)), 'B'),
            new TextDocumentContentChangePartial(new Range(new Position(0, 2), new Position(0, 3)), 'C'),
        ]);

        self::assertSame('aBC', $result);
    }
}
