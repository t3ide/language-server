<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Workspace;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Workspace\UnknownDocumentException;
use T3IDE\LanguageServer\Core\Workspace\Workspace;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentIdentifier;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;
use T3IDE\LanguageServerProtocol\Structure\VersionedTextDocumentIdentifier;

class WorkspaceTest extends TestCase
{
    private Workspace $workspace;

    protected function setUp(): void
    {
        $this->workspace = new Workspace();
    }

    public function testHasReturnsFalseForNonExistentDocument(): void
    {
        self::assertFalse($this->workspace->has('file:///nonexistent.php'));
    }

    public function testHasReturnsTrueForExistingDocument(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');
        $this->workspace->open($document);

        self::assertTrue($this->workspace->has('file:///test.php'));
    }

    public function testGetThrowsExceptionForNonExistentDocument(): void
    {
        $this->expectException(UnknownDocumentException::class);
        $this->workspace->get('file:///nonexistent.php');
    }

    public function testGetReturnsDocument(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');
        $this->workspace->open($document);

        $result = $this->workspace->get('file:///test.php');

        self::assertSame($document, $result);
    }

    public function testOpenAddsDocument(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');

        $this->workspace->open($document);

        self::assertTrue($this->workspace->has('file:///test.php'));
        self::assertEquals(1, $this->workspace->openFiles());
    }

    public function testUpdateThrowsExceptionForNonExistentDocument(): void
    {
        $identifier = new VersionedTextDocumentIdentifier(1, 'file:///nonexistent.php');

        $this->expectException(UnknownDocumentException::class);
        $this->workspace->update($identifier, 'new content');
    }

    public function testUpdateIgnoresOlderVersion(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 2, 'old content');
        $this->workspace->open($document);

        $identifier = new VersionedTextDocumentIdentifier(1, 'file:///test.php');
        $this->workspace->update($identifier, 'new content');

        $updated = $this->workspace->get('file:///test.php');
        self::assertEquals('old content', $updated->text);
        self::assertEquals(2, $updated->version);
    }

    public function testUpdateAppliesNewerVersion(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'old content');
        $this->workspace->open($document);

        $identifier = new VersionedTextDocumentIdentifier(2, 'file:///test.php');
        $this->workspace->update($identifier, 'new content');

        $updated = $this->workspace->get('file:///test.php');
        self::assertEquals('new content', $updated->text);
        self::assertEquals(2, $updated->version);
    }

    public function testOpenFilesReturnsCount(): void
    {
        self::assertEquals(0, $this->workspace->openFiles());

        $document1 = new TextDocumentItem('file:///test1.php', 'php', 1, 'content1');
        $document2 = new TextDocumentItem('file:///test2.php', 'php', 1, 'content2');

        $this->workspace->open($document1);
        $this->workspace->open($document2);

        self::assertEquals(2, $this->workspace->openFiles());
    }

    public function testRemoveDeletesDocument(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');
        $this->workspace->open($document);

        $identifier = new TextDocumentIdentifier('file:///test.php');
        $this->workspace->remove($identifier);

        self::assertFalse($this->workspace->has('file:///test.php'));
        self::assertEquals(0, $this->workspace->openFiles());
    }

    public function testRemoveIgnoresNonExistentDocument(): void
    {
        $identifier = new TextDocumentIdentifier('file:///nonexistent.php');

        $this->workspace->remove($identifier);

        // No exception should be thrown
        self::assertTrue(true);
    }

    public function testCountReturnsOpenFilesCount(): void
    {
        self::assertEquals(0, count($this->workspace));

        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');
        $this->workspace->open($document);

        self::assertEquals(1, count($this->workspace));
    }

    public function testGetIteratorReturnsArrayIterator(): void
    {
        $document = new TextDocumentItem('file:///test.php', 'php', 1, 'content');
        $this->workspace->open($document);

        $iterator = $this->workspace->getIterator();

        self::assertInstanceOf(\ArrayIterator::class, $iterator);
        self::assertEquals(['file:///test.php' => $document], iterator_to_array($iterator));
    }
}
