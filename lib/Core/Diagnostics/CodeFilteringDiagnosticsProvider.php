<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Diagnostics;

use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Filters diagnostics by diagnostic code while preserving code-less diagnostics.
 */
final class CodeFilteringDiagnosticsProvider implements DiagnosticsProviderInterface
{
    /**
     * @var array<string, true>
     */
    private array $ignoredCodes = [];

    /**
     * @param list<string> $ignoredCodes
     */
    public function __construct(private readonly DiagnosticsProviderInterface $innerProvider, array $ignoredCodes)
    {
        foreach ($ignoredCodes as $ignoredCode) {
            $this->ignoredCodes[$ignoredCode] = true;
        }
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
        return array_values(array_filter(
            $this->innerProvider->provideDiagnostics($textDocument),
            fn (Diagnostic $diagnostic): bool => $diagnostic->code === null || !isset($this->ignoredCodes[(string) $diagnostic->code]),
        ));
    }
}
