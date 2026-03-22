<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace\Locator;

use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Resolves text documents by URI from one concrete backing source.
 */
interface TextDocumentLocatorInterface
{
    public function get(string $uri): TextDocumentItem;
}
