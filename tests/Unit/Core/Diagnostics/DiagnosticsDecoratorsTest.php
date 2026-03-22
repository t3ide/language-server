<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Core\Diagnostics;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Diagnostics\AggregateDiagnosticsProvider;
use T3IDE\LanguageServer\Core\Diagnostics\CodeFilteringDiagnosticsProvider;
use T3IDE\LanguageServer\Core\Diagnostics\DiagnosticsProviderInterface;
use T3IDE\LanguageServer\Core\Diagnostics\PathExcludingDiagnosticsProvider;
use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\Position;
use T3IDE\LanguageServerProtocol\Structure\Range;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

final class DiagnosticsDecoratorsTest extends TestCase
{
    public function testAggregateAddsProviderNameAsFallbackCode(): void
    {
        $provider = new class () implements DiagnosticsProviderInterface {
            public function name(): string { return 'demo'; }
            public function provideDiagnostics(TextDocumentItem $textDocument): array
            {
                unset($textDocument);
                return [new Diagnostic(new Range(new Position(0, 0), new Position(0, 1)), 'problem')];
            }
        };

        $diagnostics = (new AggregateDiagnosticsProvider([$provider]))->provideDiagnostics(new TextDocumentItem('file:///test.php', 'php', 1, '<?php'));
        self::assertSame('demo', $diagnostics[0]->code);
    }

    public function testCodeFilteringRemovesIgnoredCodes(): void
    {
        $provider = new class () implements DiagnosticsProviderInterface {
            public function name(): string { return 'demo'; }
            public function provideDiagnostics(TextDocumentItem $textDocument): array
            {
                unset($textDocument);
                return [
                    new Diagnostic(new Range(new Position(0, 0), new Position(0, 1)), 'problem', code: 'ignore.me'),
                    new Diagnostic(new Range(new Position(1, 0), new Position(1, 1)), 'keep', code: 'keep.me'),
                ];
            }
        };

        $diagnostics = (new CodeFilteringDiagnosticsProvider($provider, ['ignore.me']))->provideDiagnostics(new TextDocumentItem('file:///test.php', 'php', 1, '<?php'));
        self::assertCount(1, $diagnostics);
        self::assertSame('keep.me', $diagnostics[0]->code);
    }

    public function testPathExcludingSkipsMatchingPaths(): void
    {
        $provider = new class () implements DiagnosticsProviderInterface {
            public function name(): string { return 'demo'; }
            public function provideDiagnostics(TextDocumentItem $textDocument): array
            {
                unset($textDocument);
                return [new Diagnostic(new Range(new Position(0, 0), new Position(0, 1)), 'problem')];
            }
        };

        $diagnostics = (new PathExcludingDiagnosticsProvider($provider, ['/tmp/vendor/*']))->provideDiagnostics(new TextDocumentItem('file:///tmp/vendor/file.php', 'php', 1, '<?php'));
        self::assertSame([], $diagnostics);
    }
}
