<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Helper\TextDocument;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Helper\TextDocument\TextDocumentUri;

final class TextDocumentUriTest extends TestCase
{
    public function testParsesFileUri(): void
    {
        $uri = TextDocumentUri::fromString('file:///tmp/example.php');

        self::assertSame(TextDocumentUri::SCHEME_FILE, $uri->scheme());
        self::assertSame('/tmp/example.php', $uri->path());
        self::assertSame('file:///tmp/example.php', (string) $uri);
    }

    public function testBuildsUriFromAbsolutePath(): void
    {
        $uri = TextDocumentUri::fromAbsolutePath('/tmp/example.php');
        self::assertSame('file:///tmp/example.php', (string) $uri);
    }

    public function testParsesAndReencodesSpacesInFileUri(): void
    {
        $uri = TextDocumentUri::fromString('file:///tmp/a%20b.php');

        self::assertSame('/tmp/a b.php', $uri->path());
        self::assertSame('file:///tmp/a%20b.php', (string) $uri);
    }

    public function testBuildsEncodedFileUriFromAbsolutePathWithSpaces(): void
    {
        $uri = TextDocumentUri::fromAbsolutePath('/tmp/a b.php');
        self::assertSame('file:///tmp/a%20b.php', (string) $uri);
    }

    public function testParsesUntitledUri(): void
    {
        $uri = TextDocumentUri::fromString('untitled:DemoDocument');

        self::assertSame(TextDocumentUri::SCHEME_UNTITLED, $uri->scheme());
        self::assertSame('DemoDocument', $uri->path());
        self::assertSame('untitled:DemoDocument', (string) $uri);
    }

    public function testThrowsForInvalidUriWithoutPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextDocumentUri::fromString('file://');
    }

    public function testThrowsForUnsupportedScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextDocumentUri::fromString('http://example.com/a.php');
    }

    public function testThrowsForPharScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextDocumentUri::fromString('phar:///tmp/archive.phar/file.php');
    }
}
