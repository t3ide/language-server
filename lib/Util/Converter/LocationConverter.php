<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Util\Converter;

use T3IDE\LanguageServerProtocol\Structure\Location;
use T3IDE\LanguageServerProtocol\Structure\Position;
use T3IDE\LanguageServerProtocol\Structure\Range;

/**
 * Creates LSP locations from byte offsets, positions, or explicit ranges.
 */
final class LocationConverter
{
    public static function fromByteOffsets(string $uri, int $startOffset, int $endOffset, string $text): Location
    {
        return new Location($uri, RangeConverter::fromByteOffsets($startOffset, $endOffset, $text));
    }

    public static function fromPosition(string $uri, Position $position): Location
    {
        return self::fromRange($uri, RangeConverter::fromPositions($position, $position));
    }

    public static function fromRange(string $uri, Range $range): Location
    {
        return new Location($uri, $range);
    }
}
