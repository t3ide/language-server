<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace;

use T3IDE\LanguageServer\Util\Converter\PositionConverter;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentContentChangePartial;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentContentChangeWholeDocument;

/**
 * Applies LSP didChange content changes to a source text in protocol order.
 */
final class TextDocumentChangeApplier
{
    /**
     * @param list<TextDocumentContentChangePartial|TextDocumentContentChangeWholeDocument> $changes
     */
    public function apply(string $currentText, array $changes): string
    {
        $updatedText = $currentText;

        foreach ($changes as $change) {
            if ($change instanceof TextDocumentContentChangeWholeDocument) {
                $updatedText = $change->text;
                continue;
            }

            $startOffset = PositionConverter::positionToByteOffset($change->range->start, $updatedText);
            $endOffset = PositionConverter::positionToByteOffset($change->range->end, $updatedText);
            if ($startOffset > $endOffset) {
                throw new \RuntimeException('Invalid text change range: start offset is greater than end offset');
            }

            $updatedText = substr($updatedText, 0, $startOffset) . $change->text . substr($updatedText, $endOffset);
        }

        return $updatedText;
    }
}
