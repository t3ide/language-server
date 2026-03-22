<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Driver;

use Amp\ByteStream\ReadableBuffer;
use Amp\ByteStream\WritableBuffer;
use Amp\PHPUnit\AsyncTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use T3IDE\LanguageServer\JsonRpc\Driver\JsonRpcDriver;

class JsonRpcDriverTest extends AsyncTestCase
{
    /**
     * @dataProvider provideParsableRequests
     */
    public function testRequestBufferedParse(
        string $parsable,
        array $expected
    ): void {
        $driver = new JsonRpcDriver(
            new ReadableBuffer($parsable),
            new WritableBuffer(),
            new NullLogger()
        );
        $collected = [];
        foreach ($driver->getMessages() as $message) {
            $collected[] = $message;
        }

        self::assertEquals($expected, $collected);
    }

    public static function provideParsableRequests(): array
    {
        $return = [];

        // 0 -------------------------------------------------------------------------------------->

        $content = '{"jsonrpc":"2.0","id":1,"method":"textDocument/hover","params":{"uri":"file:///foo.php"}}';
        $length = strlen($content);
        $msg0 = 'Content-Length: ' . $length . "\r\n\r\n" . $content;

        $expected0 = [
            'headers' => [
                'content-length' => [$length],
            ],
            'body' => $content,
        ];

        $return[] = [$msg0, [$expected0]];

        // 1 -------------------------------------------------------------------------------------->

        $msg1 = 'Content-Length: ' . $length . "\r\n" .
            "Content-Type: application/vscode-jsonrpc; charset=utf-8\r\n" .
            "\r\n" . $content;

        $expected1 = [
            'headers' => [
                'content-length' => [$length],
                'content-type' => ['application/vscode-jsonrpc; charset=utf-8'],
            ],
            'body' => $content,
        ];

        $return[] = [$msg1, [$expected1]];

        // 2 -------------------------------------------------------------------------------------->

        $msg2 = 'Content-Length: ' . $length . "\r\n" .
            "X-Test: 1\r\n" .
            "Content-Type: application/vscode-jsonrpc; charset=utf-8\r\n" .
            "X-Test: 2\r\n" .
            "\r\n" . $content;

        $expected2 = [
            'headers' => [
                'content-length' => [$length],
                'content-type' => ['application/vscode-jsonrpc; charset=utf-8'],
                'x-test' => ['1', '2'],
            ],
            'body' => $content,
        ];

        $return[] = [$msg2, [$expected2]];

        // 3 -------------------------------------------------------------------------------------->

        $return[] = [$msg0 . $msg1 . $msg2, [$expected0, $expected1, $expected2]];

        return $return;
    }
}
