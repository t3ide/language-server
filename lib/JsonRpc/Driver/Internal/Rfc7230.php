<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Driver\Internal;

/**
 * Taken from amphp/http.
 *
 * MIT License
 * Copyright (c) 2018-2023 amphp
 * https://github.com/amphp/http/blob/2.x/src/Http1/Rfc7230.php
 *
 * @link https://tools.ietf.org/html/rfc7230
 * @link https://tools.ietf.org/html/rfc2616
 * @link https://tools.ietf.org/html/rfc5234
 *
 * @phpstan-import-type HeaderMapType from \T3IDE\LanguageServer\JsonRpc\Request\Message
 * @phpstan-import-type HeaderPairsType from \T3IDE\LanguageServer\JsonRpc\Request\Message
 *
 * @phpstan-type MatchListType = list<array{non-empty-string, non-empty-string, string}>
 */
final class Rfc7230
{
    // We make use of possessive modifiers, which gives a slight performance boost
    private const HEADER_REGEX = "(^([^()<>@,;:\\\"/[\]?={}\x01-\x20\x7F]++):[ \t]*+((?:[ \t]*+[\x21-\x7E\x80-\xFF]++)*+)[ \t]*+\r\n)m";
    private const HEADER_FOLD_REGEX = "(\r\n[ \t]++)";

    private const HEADER_SPRINTF = [
        0 => '',
        1 => "%s: %s\r\n",
        2 => "%s: %s\r\n%s: %s\r\n",
        3 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        4 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        5 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        6 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        7 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        8 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        9 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
        10 => "%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n%s: %s\r\n",
    ];

    /**
     * Parses headers according to RFC 7230 and 2616.
     *
     * Allows empty header values, as HTTP/1.0 allows that.
     *
     * @throws InvalidHeaderException if invalid headers have been passed
     *
     * @return HeaderMapType associative array mapping header names to arrays of values
     */
    public static function parseHeaders(string $rawHeaders): array
    {
        $matches = self::matchHeaders($rawHeaders);

        $headers = [];

        foreach ($matches as $header) {
            $headers[strtolower($header[1])][] = $header[2];
        }

        return $headers;
    }

    /**
     * Parses headers according to RFC 7230 and 2616.
     *
     * Allows empty header values, as HTTP/1.0 allows that.
     *
     * @throws InvalidHeaderException if invalid headers have been passed
     *
     * @return HeaderPairsType list of [field, value] header pairs
     */
    public static function parseHeaderPairs(string $rawHeaders): array
    {
        $matches = self::matchHeaders($rawHeaders);

        $headers = [];

        foreach ($matches as $match) {
            // We avoid a call to \trim() here due to the regex.
            // Accessing matches directly is slightly faster vs. using foreach (... as [...]).
            $headers[] = [$match[1], $match[2]];
        }

        return $headers;
    }

    /**
     * @return MatchListType
     */
    private static function matchHeaders(string $rawHeaders): array
    {
        // Ensure that the last line also ends with a newline, this is important.
        assert(str_ends_with($rawHeaders, "\r\n"), 'Argument 1 must end with CRLF: ' . bin2hex($rawHeaders));

        $count = preg_match_all(self::HEADER_REGEX, $rawHeaders, $matches, PREG_SET_ORDER);

        // If these aren't the same, then one line didn't match and there's an invalid header.
        if ($count !== substr_count($rawHeaders, "\n")) {
            // Folding is deprecated, see https://tools.ietf.org/html/rfc7230#section-3.2.4
            if (self::containsFoldedHeaders($rawHeaders)) {
                throw new InvalidHeaderException('Invalid header syntax: Obsolete line folding');
            }

            throw new InvalidHeaderException('Invalid header syntax');
        }

        return array_map(
            /**
             * @param array<int, string> $match
             *
             * @return MatchListType
             */
            static function (array $match): array {
                \assert($match[0] !== '');
                \assert($match[1] !== '');

                return [$match[0], $match[1], $match[2]];
            },
            $matches
        );
    }

    /**
     * Folding is deprecated, see https://tools.ietf.org/html/rfc7230#section-3.2.4.
     */
    public static function containsFoldedHeaders(string $rawHeaders): bool
    {
        if (preg_match(self::HEADER_FOLD_REGEX, $rawHeaders)) {
            return true;
        }

        return false;
    }

    /**
     * Format headers in to their on-the-wire format.
     *
     * Headers are always validated syntactically. This protects against response splitting and header injection
     * attacks.
     *
     * @param HeaderMapType $headers headers in a format as returned by {@see parseHeaders()}
     *
     * @throws InvalidHeaderException if header names or values are invalid
     *
     * @return string formatted headers
     */
    public static function formatHeaders(array $headers): string
    {
        $headerList = [];

        foreach ($headers as $name => $values) {
            if (!is_array($values)) {
                $values = [$values];
            }
            foreach ($values as $value) {
                // PHP casts integer-like keys to integers
                $headerList[] = [(string)$name, (string)$value];
            }
        }

        return self::formatHeaderPairs($headerList);
    }

    /**
     * Format headers in to their on-the-wire HTTP/1 format.
     *
     * Headers are always validated syntactically. This protects against response splitting and header injection
     * attacks.
     *
     * @param HeaderPairsType $headers list of headers in [field, value] format as returned by
     *
     * @see HttpMessage::getHeaderPairs()
     *
     * @throws InvalidHeaderException if header names or values are invalid
     *
     * @return string formatted headers
     */
    public static function formatHeaderPairs(array $headers): string
    {
        $lines = count($headers);
        $bytes = sprintf(
            self::HEADER_SPRINTF[$lines] ?? str_repeat(self::HEADER_SPRINTF[1], $lines),
            ...array_merge(...$headers),
        );
        $count = preg_match_all(self::HEADER_REGEX, $bytes);

        if ($lines !== $count || $lines !== substr_count($bytes, "\n")) {
            throw new InvalidHeaderException('Invalid headers');
        }

        return $bytes;
    }

    // @codeCoverageIgnoreStart
    private function __construct()
    {
        // forbid instances
    }
    // @codeCoverageIgnoreEnd
}
