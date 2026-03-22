<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Util\Converter;

use T3IDE\LanguageServer\Helper\TextDocument\LineColumn;
use T3IDE\LanguageServerProtocol\Structure\Position;

final class PositionConverter
{
    public static function byteOffsetToPosition(int $offset, string $text): Position
    {
        if ($offset > strlen($text)) {
            $offset = strlen($text);
        }

        $lineCol = LineColumn::fromByteOffset($text, $offset, true);

        return new Position($lineCol->line - 1, $lineCol->column - 1);
    }

    /**
     * Convert UTF-16 position to byteoffset.
     */
    public static function positionToByteOffset(Position $position, string $text): int
    {
        // get byte offset position of line start
        $lineCol = new LineColumn($position->line + 1, 1);
        $byteOffset = $lineCol->toByteOffset($text);

        // convert line to UTF-16 as Position character is UTF-16 code unit position
        $rest = substr($text, $byteOffset);
        $lineEnd = strpos($rest, "\n");
        if ($lineEnd !== false) {
            $rest = substr($rest, 0, $lineEnd);
        }
        $rest = self::normalizeUtf16($rest);
        $seg = substr($rest, 0, $position->character * 2);
        $utf8 = mb_convert_encoding($seg, 'UTF-8', 'UTF-16');

        return $byteOffset + strlen($utf8);
    }

    /**
     * Stolen from: https://github.com/symfony/symfony/issues/45459#issuecomment-1045502304.
     */
    private static function normalizeUtf16(string $string): string
    {
        /** @var false|string $utf16 */
        $utf16 = mb_convert_encoding($string, 'UTF-16', 'UTF-8');
        if (!is_string($utf16)) {
            throw new \RuntimeException('String cannot be converted to UTF-16');
        }

        return $utf16;
    }
}
