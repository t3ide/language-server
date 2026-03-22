<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Driver;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\HeaderSizeException;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\InvalidHeaderException;
use T3IDE\LanguageServer\JsonRpc\Driver\Internal\MessageParser;

class MessageParserTest extends TestCase
{
    public function testAppend(): void
    {
        $buffer = new MessageParser();

        self::assertFalse($buffer->hasData());
        self::assertEmpty($buffer->getBuffer());

        $buffer->append('foo');

        self::assertTrue($buffer->hasData());
        self::assertEquals('foo', $buffer->getBuffer());

        $buffer->append('bar');
        self::assertEquals('foobar', $buffer->getBuffer());
    }

    public function testReadBufferClear(): void
    {
        $buffer = new MessageParser();
        $buffer->append('foo');

        self::assertTrue($buffer->hasData());

        $buffer->clear();

        self::assertFalse($buffer->hasData());
        self::assertEmpty($buffer->getBuffer());
    }

    public function testHeaderException(): void
    {
        $this->expectException(HeaderSizeException::class);

        $buffer = new MessageParser();

        for ($i = 0; $i < MessageParser::DEFAULT_HEADER_SIZE_LIMIT; $i++) {
            $buffer->append('a');
        }
        $buffer->append('foo');
        $buffer->parseMessage();
    }

    public function testInvalidContentLength(): void
    {
        $this->expectException(InvalidHeaderException::class);

        $buffer = new MessageParser();

        $buffer->append('Any-Header: test' . MessageParser::HEADER_LINE_ENDING);
        $buffer->append('Content-Length: foo' . MessageParser::HEADER_SEPARATOR);
        $buffer->parseMessage();
    }

    public function testContentLengthTooLarge(): void
    {
        $this->expectException(InvalidHeaderException::class);

        $buffer = new MessageParser();

        $buffer->append('Any-Header: test' . MessageParser::HEADER_LINE_ENDING);
        $buffer->append('Content-Length: ' . (MessageParser::DEFAULT_BODY_SIZE_LIMIT + 1) . MessageParser::HEADER_SEPARATOR);
        $buffer->parseMessage();
    }

    public function testMessage(): void
    {
        $buffer = new MessageParser();

        $buffer->append('Content-Length: 3' . MessageParser::HEADER_SEPARATOR);
        $buffer->append('foo');
        self::assertEquals($buffer->parseMessage(), ['headers' => ['content-length' => ['3']], 'body' => 'foo']);
        self::assertEmpty($buffer->getBuffer());
    }

    public function testPartialMessage(): void
    {
        $buffer = new MessageParser();

        $buffer->append('Content-Length: 4' . MessageParser::HEADER_SEPARATOR);
        $buffer->append('foo');
        self::assertNull($buffer->parseMessage());
        self::assertNotEmpty($buffer->getBuffer());
    }

    public function testMultipleMessages(): void
    {
        $contents = [
            'foo',
            'foobar',
            'bazfoobar',
        ];
        $buffer = new MessageParser();

        foreach ($contents as $content) {
            $buffer->append('Content-Length: ' . strlen($content) . MessageParser::HEADER_SEPARATOR);
            $buffer->append($content);
        }
        while (($result = $buffer->parseMessage()) !== null) {
            $content = array_shift($contents);
            self::assertEquals($result, ['headers' => ['content-length' => [strlen($content)]], 'body' => $content]);
        }
        self::assertEmpty($buffer->getBuffer());
    }

    public function testMultipleMessagesWithLineFeed(): void
    {
        $contents = [
            'foo',
            'foobar',
            'bazfoobar',
        ];
        $buffer = new MessageParser();

        foreach ($contents as $content) {
            $buffer->append('Content-Length: ' . strlen($content) . MessageParser::HEADER_SEPARATOR);
            $buffer->append($content . MessageParser::HEADER_LINE_ENDING);
        }
        while (($result = $buffer->parseMessage()) !== null) {
            $content = array_shift($contents);
            self::assertEquals($result, ['headers' => ['content-length' => [strlen($content)]], 'body' => $content]);
        }
        self::assertEmpty($buffer->getBuffer());
    }

    public function testUnicode(): void
    {
        $buffer = new MessageParser();
        $message = 'contains 😼😼😼😼😼 unicode 👩🏽‍👨🏽‍👦🏽‍👧🏽 and other characters';
        $messageLength = strlen($message);

        $buffer->append('Content-Length: ' . $messageLength . MessageParser::HEADER_SEPARATOR);
        $buffer->append($message);
        $parsed = $buffer->parseMessage();
        self::assertEquals($parsed, ['headers' => ['content-length' => [$messageLength]], 'body' => $message]);
        self::assertEmpty($buffer->getBuffer());
    }
}
