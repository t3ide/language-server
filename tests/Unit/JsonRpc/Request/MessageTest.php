<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\JsonRpc\Request;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\JsonRpc\Request\Message;

final class MessageTest extends TestCase
{
    public function testWithHeaderReplacesAndNormalizesHeaderValues(): void
    {
        $message = new Message('2.0', 'body', ['Content-Type' => ['text/plain']]);
        $updated = $message->withHeader('X-Test', 'one');

        self::assertFalse($message->hasHeader('X-Test'));
        self::assertSame(['one'], $updated->getHeader('x-test'));
        self::assertSame('one', $updated->getHeaderLine('x-test'));
    }

    public function testWithAddedHeaderAppendsValuesToExistingHeader(): void
    {
        $message = new Message('2.0', 'body', ['X-Test' => ['one']]);
        $updated = $message->withAddedHeader('x-test', ['two', 'three']);

        self::assertSame(['one', 'two', 'three'], $updated->getHeader('X-Test'));
    }

    public function testWithoutHeaderRemovesHeaderCaseInsensitively(): void
    {
        $message = new Message('2.0', 'body', ['X-Test' => ['one']]);
        $updated = $message->withoutHeader('x-test');

        self::assertFalse($updated->hasHeader('X-Test'));
        self::assertSame([], $updated->getHeader('X-Test'));
    }

    public function testGetBodyCreatesEmptyStreamWhenBodyIsNull(): void
    {
        $message = new Message('2.0', null);

        self::assertSame('', $message->getBody()->getContents());
    }

    public function testRejectsNonStringHeaderValues(): void
    {
        $message = new Message('2.0');
        $method = new \ReflectionMethod($message, 'withHeader');

        $this->expectException(\InvalidArgumentException::class);

        $method->invoke($message, 'X-Test', ['valid', 123]);
    }
}
