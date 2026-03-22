<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Workspace;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Workspace\Locator\ChainDocumentLocator;
use T3IDE\LanguageServer\Core\Workspace\Locator\FilesystemDocumentLocator;
use T3IDE\LanguageServer\Core\Workspace\Locator\WorkspaceDocumentLocator;
use T3IDE\LanguageServer\Core\Workspace\Workspace;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

final class DocumentLocatorTest extends TestCase
{
    public function testWorkspaceLocatorReturnsOpenDocument(): void
    {
        $workspace = new Workspace();
        $workspace->open(new TextDocumentItem('file:///tmp/test.php', 'php', 1, '<?php echo 1;'));
        $locator = new WorkspaceDocumentLocator($workspace);

        self::assertSame('<?php echo 1;', $locator->get('file:///tmp/test.php')->text);
    }

    public function testFilesystemLocatorLoadsFileContents(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ls_');
        self::assertNotFalse($file);
        file_put_contents($file, 'hello');

        $locator = new FilesystemDocumentLocator();
        self::assertSame('hello', $locator->get('file://' . $file)->text);
        unlink($file);
    }

    public function testChainLocatorFallsBackToNextLocator(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ls_');
        self::assertNotFalse($file);
        file_put_contents($file, 'fallback');

        $chain = new ChainDocumentLocator([
            new WorkspaceDocumentLocator(new Workspace()),
            new FilesystemDocumentLocator(),
        ]);

        self::assertSame('fallback', $chain->get('file://' . $file)->text);
        unlink($file);
    }
}
