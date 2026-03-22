<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Util\Converter;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Util\Converter\RangeConverter;

final class RangeConverterTest extends TestCase
{
    public function testConvertsByteOffsetsToRange(): void
    {
        $range = RangeConverter::fromByteOffsets(6, 11, "hello\nworld");

        self::assertSame(1, $range->start->line);
        self::assertSame(0, $range->start->character);
        self::assertSame(1, $range->end->line);
        self::assertSame(5, $range->end->character);
    }

    public function testThrowsWhenStartOffsetIsGreaterThanEndOffset(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RangeConverter::fromByteOffsets(5, 4, 'hello');
    }
}
