<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Driver;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\InvalidHeaderException;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\Rfc7230;

/**
 * Taken from amphp/http and slightly adapted.
 *
 * MIT License
 * Copyright (c) 2018-2023 amphp
 * https://github.com/amphp/http/blob/2.x/test/Http1/Rfc7230Test.php
 */
class Rfc7230Test extends TestCase
{
    /**
     * @dataProvider provideValidHeaders
     */
    public function testValidHeaderPairParsing(string $rawHeaders, array $expectedResult): void
    {
        $result = Rfc7230::parseHeaderPairs($rawHeaders);
        self::assertSame($result, $expectedResult);
    }

    /**
     * @dataProvider provideValidHeaders
     */
    public function testValidHeaderParsing(string $rawHeaders, array $expectedResult): void
    {
        $result = Rfc7230::parseHeaders($rawHeaders);
        $headers = $this->mapHeaderPairs($expectedResult);
        self::assertSame($result, $headers);
    }

    /**
     * @dataProvider provideValidHeaders
     */
    public function testValidHeaderPairFormatting(string $rawHeaders /* ignored for this case */, array $expectedResult): void
    {
        $result = Rfc7230::parseHeaderPairs(Rfc7230::formatHeaderPairs($expectedResult));
        self::assertSame($result, $expectedResult);
    }

    /**
     * @dataProvider provideValidHeaders
     */
    public function testValidHeaderFormattingDifferentCasing(string $rawHeaders /* ignored for this case */, array $expectedResult): void
    {
        $headers = [];
        foreach ($expectedResult as [$name, $value]) {
            // No strtolower
            $headers[$name] ??= [];
            $headers[$name][] = $value;
        }

        $result = Rfc7230::parseHeaderPairs(Rfc7230::formatHeaders($headers));
        self::assertSame($result, $expectedResult);
    }

    public function provideValidHeaders(): array
    {
        return [
            ["x:y\r\n", [['x', 'y']]],
            ["server:\tamphp.org\r\n", [['server', 'amphp.org']]],
            ["server: \tamphp.org  \t \r\n", [['server', 'amphp.org']]],
            ["server: \tamphp.org  \t \r\nServer: amphp.org\r\n", [['server', 'amphp.org'], ['Server', 'amphp.org']]],
            ["ser124ver:\tamphp.org\r\n", [['ser124ver', 'amphp.org']]],
            ["123: 321\r\n", [['123', '321']]],
            ["AbC: Test\r\n", [['AbC', 'Test']]],
        ];
    }

    /**
     * @dataProvider provideInvalidHeaders
     */
    public function testInvalidHeaderParsing(string $rawHeaders): void
    {
        $this->expectException(InvalidHeaderException::class);
        Rfc7230::parseHeaders($rawHeaders);
    }

    public function provideInvalidHeaders(): array
    {
        return [
            [" x:y\r\n"],
            ["x :z\r\n"],
            [" x:z\r\n"],
            ["x :z\nfoo: bar\r\n"],
            ["x:z\nfoo: bar\r\n"],
            ["ser ver:\tamphp.org\r\n"],
            ["server:\tamphp.org\r\n fold\r\n"],
        ];
    }

    public function testThrowsOnHttp2PseudoHeaders(): void
    {
        $headers = [
            'foobar' => ['bar'],
            ':method' => ['GET'],
            'x' => ['y'],
        ];

        $this->expectException(InvalidHeaderException::class);

        Rfc7230::formatHeaders($headers);
    }

    public function testDetectsHeaderInjectionsWithLfInValue(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(['foobar' => ["test\nbar"]]);
    }

    public function testDetectsHeaderInjectionsWithCrInValue(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(['foobar' => ["test\rbar"]]);
    }

    public function testDetectsHeaderInjectionsWithCrLfInValue(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(['foobar' => ["test\r\nbar"]]);
    }

    public function testDetectsHeaderInjectionsWithCrLfAndColonInValue(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(['foobar' => ["test\r\nfoo: bar"]]);
    }

    public function testDetectsHeaderInjectionsWithCrInName(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(["foobar\rfoobar" => ['bar']]);
    }

    public function testDetectsHeaderInjectionsWithLfInName(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(["foobar\nfoobar" => ['bar']]);
    }

    public function testDetectsHeaderInjectionsWithCrLfInName(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(["foobar\r\nfoobar" => ['bar']]);
    }

    public function testDetectsHeaderInjectionsWithCrLfAndColonInName(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(["foobar: test\r\nfoobar" => ['bar']]);
    }

    public function testDetectsInvalidHeaderSyntax(): void
    {
        $this->expectException(InvalidHeaderException::class);
        $this->expectExceptionMessage('Invalid headers');

        Rfc7230::formatHeaders(['foo bar' => ['bar']]);
    }

    /**
     * Convert the output of {@see Rfc7230::parseHeaderPairs()} or {@see HttpMessage::getHeaderPairs()} into the structure
     * returned by {@see Rfc7230::parseHeaders()} or {@see HttpMessage::getHeaders()}.
     *
     * @param list<array{non-empty-string, string}> $pairs
     *
     * @return array<non-empty-string, list<string>>
     */
    public function mapHeaderPairs(array $pairs): array
    {
        $headers = [];

        foreach ($pairs as $header) {
            /* @psalm-suppress RedundantCondition */
            \assert(
                \count($header) === 2
                && \array_is_list($header)
                && \is_string($header[0])
                && \is_string($header[1])
            );

            $headers[\strtolower($header[0])][] = $header[1];
        }

        return $headers;
    }
}
