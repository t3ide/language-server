<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Util\Converter;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Util\Converter\TextEditConverter;
use T3IDE\LanguageServer\Util\Converter\WorkspaceEditConverter;

final class WorkspaceEditConverterTest extends TestCase
{
    public function testCreatesWorkspaceEditFromChangesByUri(): void
    {
        $edit = TextEditConverter::fromByteOffsets(0, 3, 'foo', 'bar');
        $workspaceEdit = WorkspaceEditConverter::fromChangesByUri([
            'file:///test.php' => [$edit],
        ]);

        self::assertArrayHasKey('file:///test.php', $workspaceEdit->changes ?? []);
        self::assertCount(1, $workspaceEdit->changes['file:///test.php']);
    }

    public function testCreatesWorkspaceEditFromVersionedDocumentEdits(): void
    {
        $edit = TextEditConverter::fromByteOffsets(0, 3, 'foo', 'bar');
        $workspaceEdit = WorkspaceEditConverter::fromVersionedDocumentEdits([
            ['uri' => 'file:///test.php', 'version' => 2, 'edits' => [$edit]],
        ]);

        self::assertNotNull($workspaceEdit->documentChanges);
        self::assertCount(1, $workspaceEdit->documentChanges);
        self::assertSame('file:///test.php', $workspaceEdit->documentChanges[0]->textDocument->uri);
        self::assertSame(2, $workspaceEdit->documentChanges[0]->textDocument->version);
    }
}
