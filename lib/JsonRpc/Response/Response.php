<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Response;

use Amp\ByteStream\ReadableStream;
use T3IDE\LanguageServer\JsonRpc\Request\Message;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message as RpcMessage;
use T3IDE\LanguageServer\JsonRpc\Stream\PsrInputStream;

class Response extends Message implements ResponseInterface
{
    /**
     * Default flags for json_encode; value of:
     *
     * JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
     *
     * @var int
     */
    public const DEFAULT_JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;

    /**
     * @param array<array-key, mixed> $headers
     */
    public function __construct(?RpcMessage $message, array $headers = [], int $encodingOptions = self::DEFAULT_JSON_FLAGS)
    {
        $body = $message ? $this->jsonEncode($message, $encodingOptions) : null;
        parent::__construct('2.0', $body, $headers);
    }

    /**
     * Encode the provided data to JSON.
     *
     * @throws \InvalidArgumentException if unable to encode the $data to JSON
     */
    private function jsonEncode(RpcMessage $message, int $encodingOptions): string
    {
        // Clear json_last_error()
        json_encode(null);
        $json = json_encode($message, $encodingOptions);
        if ($json === false || json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException(sprintf(
                'Unable to encode data to JSON in %s: %s',
                __CLASS__,
                json_last_error_msg()
            ), 1755680782);
        }
        return $json;
    }

    public function getBodyAsStream(): ReadableStream
    {
        return new PsrInputStream($this->getBody());
    }
}
