<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Util\Converter;

use T3IDE\LanguageServerProtocol\Structure\Position;
use T3IDE\LanguageServerProtocol\Structure\Range;

/**
 * Converts byte offsets or explicit positions into LSP ranges.
 */
final class RangeConverter
{
    public static function fromPositions(Position $start, Position $end): Range
    {
        return new Range($start, $end);
    }

    public static function fromByteOffsets(int $startOffset, int $endOffset, string $text): Range
    {
        if ($startOffset > $endOffset) {
            throw new \InvalidArgumentException('Start offset must be smaller than or equal to end offset');
        }

        return new Range(
            PositionConverter::byteOffsetToPosition($startOffset, $text),
            PositionConverter::byteOffsetToPosition($endOffset, $text),
        );
    }
}
