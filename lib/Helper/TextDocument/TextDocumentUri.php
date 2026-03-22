<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Helper\TextDocument;

/**
 * Represents and validates text document URIs in a normalized form.
 */
final class TextDocumentUri
{
    public const SCHEME_FILE = 'file';
    public const SCHEME_UNTITLED = 'untitled';

    /**
     * @var list<string>
     */
    private const SUPPORTED_SCHEMES = [self::SCHEME_FILE, self::SCHEME_UNTITLED];

    private function __construct(private readonly string $scheme, private readonly string $path)
    {
    }

    public static function fromString(string $uri): self
    {
        if ($uri === '') {
            throw new \InvalidArgumentException('URI must not be empty');
        }

        if (str_starts_with($uri, self::SCHEME_UNTITLED . ':')) {
            return new self(self::SCHEME_UNTITLED, substr($uri, strlen(self::SCHEME_UNTITLED . ':')));
        }

        $parts = parse_url($uri);
        if ($parts === false) {
            throw new \InvalidArgumentException(sprintf('Invalid URI "%s"', $uri));
        }

        $scheme = $parts['scheme'] ?? null;
        $path = $parts['path'] ?? null;
        if (!is_string($scheme) || !in_array($scheme, self::SUPPORTED_SCHEMES, true)) {
            throw new \InvalidArgumentException(sprintf('Unsupported URI scheme "%s"', (string) $scheme));
        }
        if (!is_string($path) || $path === '') {
            throw new \InvalidArgumentException(sprintf('URI "%s" has no path component', $uri));
        }

        return new self($scheme, rawurldecode($path));
    }

    public static function fromAbsolutePath(string $absolutePath): self
    {
        if ($absolutePath === '' || $absolutePath[0] !== '/') {
            throw new \InvalidArgumentException(sprintf('Path "%s" must be absolute', $absolutePath));
        }

        return new self(self::SCHEME_FILE, $absolutePath);
    }

    public function scheme(): string
    {
        return $this->scheme;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function __toString(): string
    {
        if ($this->scheme === self::SCHEME_UNTITLED) {
            return self::SCHEME_UNTITLED . ':' . $this->path;
        }

        return self::SCHEME_FILE . '://' . str_replace('%2F', '/', rawurlencode($this->path));
    }
}
