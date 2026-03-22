<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Driver\Internal;

/**
 * @phpstan-import-type HeaderMapType from \T3IDE\LanguageServer\JsonRpc\Request\Message
 *
 * @phpstan-type ParsedMessage = array{'headers': HeaderMapType, 'body': string}
 */
class MessageParser
{
    public const HEADER_LINE_ENDING = "\r\n";
    public const HEADER_SEPARATOR = self::HEADER_LINE_ENDING . self::HEADER_LINE_ENDING;

    public const DEFAULT_HEADER_SIZE_LIMIT = 32 * 1024;
    public const DEFAULT_BODY_SIZE_LIMIT = 128 * 1024;

    private string $buffer = '';
    private readonly int $headerLineEndingSize;
    private readonly int $headerSeparatorSize;

    public function __construct(
        private readonly int $headerSizeLimit = self::DEFAULT_HEADER_SIZE_LIMIT,
        private readonly int $bodySizeLimit = self::DEFAULT_BODY_SIZE_LIMIT,
    ) {
        $this->headerLineEndingSize = strlen(self::HEADER_LINE_ENDING);
        $this->headerSeparatorSize = strlen(self::HEADER_SEPARATOR);
    }

    public function append(string $data): void
    {
        $this->buffer .= $data;
    }

    public function clear(): void
    {
        $this->buffer = '';
    }

    public function getBuffer(): string
    {
        return $this->buffer;
    }

    public function hasData(): bool
    {
        return $this->buffer !== '';
    }

    /**
     * @return ParsedMessage|null
     */
    public function parseMessage(): ?array
    {
        $currentBufferSize = strlen($this->buffer);
        if ($currentBufferSize > $this->headerSizeLimit) {
            throw new HeaderSizeException(
                'Bad Request: header size violation',
                1755620503
            );
        }
        if (($pos = strpos($this->buffer, self::HEADER_SEPARATOR)) === false) {
            return null;
        }
        $rawHeaders = substr($this->buffer, 0, $pos + $this->headerLineEndingSize);
        $bodyStartPosition = $pos + $this->headerSeparatorSize;

        $headers = Rfc7230::parseHeaders($rawHeaders);
        $contentLength = $this->validateAndGetContentLength($headers);

        if ($contentLength > $currentBufferSize - $bodyStartPosition) {
            return null;
        }

        $bodyData = substr($this->buffer, $bodyStartPosition, $contentLength);
        $this->buffer = ltrim(substr($this->buffer, $contentLength + $bodyStartPosition), self::HEADER_LINE_ENDING);

        return [
            'headers' => $headers,
            'body'    => $bodyData,
        ];
    }

    /**
     * @param HeaderMapType $headers
     */
    private function validateAndGetContentLength(array $headers): int
    {
        if (isset($headers['content-length'][1])) {
            throw new InvalidHeaderException(
                'Bad Request: multiple content-length headers',
                1755621123
            );
        }

        $contentLength = 0;
        $cl = $headers['content-length'][0] ?? null;
        if ($cl !== null) {
            if (!preg_match('/^(?:0|[1-9]\\d*)$/', $cl)) {
                throw new InvalidHeaderException(
                    'Bad Request: invalid content length',
                    1755621134
                );
            }
            $contentLength = (int)$cl;
        }

        if ($contentLength <= 0 || $contentLength > $this->bodySizeLimit) {
            throw new InvalidHeaderException(
                'Bad Request: invalid content length',
                1755621135
            );
        }

        return $contentLength;
    }
}
