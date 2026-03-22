<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Util\Converter;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Util\Converter\LocationConverter;
use T3IDE\LanguageServerProtocol\Structure\Position;

final class LocationConverterTest extends TestCase
{
    public function testCreatesLocationFromPosition(): void
    {
        $location = LocationConverter::fromPosition('file:///test.php', new Position(3, 4));

        self::assertSame('file:///test.php', $location->uri);
        self::assertSame(3, $location->range->start->line);
        self::assertSame(4, $location->range->start->character);
        self::assertSame(3, $location->range->end->line);
        self::assertSame(4, $location->range->end->character);
    }
}
