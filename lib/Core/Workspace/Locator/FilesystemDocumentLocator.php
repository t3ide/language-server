<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace\Locator;

use T3IDE\LanguageServer\Core\Workspace\UnknownDocumentException;
use T3IDE\LanguageServer\Helper\TextDocument\TextDocumentUri;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Reads text documents from the local filesystem for file:// URIs.
 */
final class FilesystemDocumentLocator implements TextDocumentLocatorInterface
{
    public function get(string $uri): TextDocumentItem
    {
        $documentUri = TextDocumentUri::fromString($uri);
        if ($documentUri->scheme() !== TextDocumentUri::SCHEME_FILE) {
            throw new UnknownDocumentException($uri);
        }

        $path = $documentUri->path();
        if (!is_file($path)) {
            throw new UnknownDocumentException($uri);
        }

        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            throw new UnknownDocumentException($uri);
        }

        return new TextDocumentItem($uri, '', 0, $contents);
    }
}
