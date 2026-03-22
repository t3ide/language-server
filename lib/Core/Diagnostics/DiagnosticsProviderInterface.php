<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Diagnostics;

use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Produces diagnostics for a single text document.
 */
interface DiagnosticsProviderInterface
{
    public function name(): string;

    /**
     * @return list<Diagnostic>
     */
    public function provideDiagnostics(TextDocumentItem $textDocument): array;
}
