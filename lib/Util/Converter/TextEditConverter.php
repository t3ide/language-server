<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Util\Converter;

use T3IDE\LanguageServerProtocol\Structure\TextEdit;

/**
 * Creates LSP text edits from byte-offset based edit intents.
 */
final class TextEditConverter
{
    public static function fromByteOffsets(
        int $startOffset,
        int $endOffset,
        string $newText,
        string $documentText,
    ): TextEdit {
        return new TextEdit(RangeConverter::fromByteOffsets($startOffset, $endOffset, $documentText), $newText);
    }
}
