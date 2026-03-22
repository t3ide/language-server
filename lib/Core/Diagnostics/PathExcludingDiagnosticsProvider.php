<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Diagnostics;

use T3IDE\LanguageServer\Helper\TextDocument\TextDocumentUri;
use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Skips diagnostics for documents whose path matches configured glob patterns.
 */
final class PathExcludingDiagnosticsProvider implements DiagnosticsProviderInterface
{
    /**
     * @param list<string> $excludePatterns
     */
    public function __construct(private readonly DiagnosticsProviderInterface $innerProvider, private readonly array $excludePatterns)
    {
    }

    public function name(): string
    {
        return $this->innerProvider->name();
    }

    /**
     * @return list<Diagnostic>
     */
    public function provideDiagnostics(TextDocumentItem $textDocument): array
    {
        $path = TextDocumentUri::fromString($textDocument->uri)->path();
        foreach ($this->excludePatterns as $pattern) {
            if (fnmatch($pattern, $path)) {
                return [];
            }
        }

        return $this->innerProvider->provideDiagnostics($textDocument);
    }
}
