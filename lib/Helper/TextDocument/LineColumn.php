<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Helper\TextDocument;

/**
 * Value object for line / column position.
 *
 * Lines and columns start with 1.
 *
 * The "a" in "abcd" would have line "1" and column "1".
 */
final class LineColumn
{
    private const NEWLINE_PATTERN = '\\r\\n|\\n|\\r';
    private const NEWLINE_SPLIT_PATTERN = '{(' . self::NEWLINE_PATTERN . ')}';

    /**
     * @var int<1, max>
     */
    public readonly int $line;

    /**
     * @var int<1, max>
     */
    public readonly int $column;

    public function __construct(int $line, int $column)
    {
        if ($line < 1) {
            throw new \RuntimeException(sprintf(
                'Line number cannot be less than 1 (got "%s")',
                $line
            ));
        }
        if ($column < 1) {
            throw new \RuntimeException(sprintf(
                'Col number cannot be less than 1 (got "%s")',
                $column
            ));
        }

        /* @var int<1, max> $line */
        /* @var int<1, max> $column */

        $this->line = $line;
        $this->column = $column;
    }

    public function toByteOffset(string $text): int
    {
        $linesAndDelims = (array)preg_split(self::NEWLINE_SPLIT_PATTERN, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (count($linesAndDelims) === 0) {
            return strlen((string)reset($linesAndDelims));
        }

        $lineNb = 1;
        $offset = 0;
        foreach ($linesAndDelims as $lineOrDelim) {
            $lineOrDelim = (string)$lineOrDelim;

            if ((bool)preg_match(self::NEWLINE_SPLIT_PATTERN, (string)$lineOrDelim)) {
                $lineNb++;
                $offset += strlen($lineOrDelim);
                continue;
            }

            if ($lineNb === $this->line) {
                $lineSection = mb_substr(
                    $lineOrDelim,
                    0,
                    $this->column - 1
                );
                return $offset + (int)strlen($lineSection);
            }

            $offset += strlen((string)$lineOrDelim);
        }

        return strlen($text);
    }

    public static function fromByteOffset(string $text, int $byteOffset, bool $lspPosition = false): self
    {
        if ($byteOffset > strlen($text)) {
            $byteOffset = strlen($text);
        }

        $lines = preg_split(self::NEWLINE_SPLIT_PATTERN, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($lines === false) {
            throw new \RuntimeException(
                'Failed to preg-split text into lines'
            );
        }

        $offset = 0;
        $lineNb = 0;
        foreach ($lines as $lineOrDelim) {
            $lineOrDelim = (string)$lineOrDelim;

            if ((bool)preg_match(self::NEWLINE_SPLIT_PATTERN, (string)$lineOrDelim)) {
                $offset += strlen($lineOrDelim);
                continue;
            }
            $lineNb++;

            $start = $offset;
            $end = $offset + strlen($lineOrDelim);

            // if the offset is in line...
            if ($byteOffset >= $start && $byteOffset <= $end) {
                $section = substr(
                    $lineOrDelim,
                    0,
                    $byteOffset - $start
                );
                if ($lspPosition) {
                    $utf16 = \mb_convert_encoding($section, 'UTF-16', 'UTF-8');
                    return new self(
                        $lineNb,
                        (int)(strlen($utf16) / 2) + 1,
                    );
                }

                return new self($lineNb, mb_strlen($section) + 1);
            }

            $offset = $end;
        }

        throw new \OutOfBoundsException(sprintf(
            'Byte offset %s is larger than text length %s',
            $byteOffset,
            strlen($text)
        ));
    }
}
