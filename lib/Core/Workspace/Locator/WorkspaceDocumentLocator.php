<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace\Locator;

use T3IDE\LanguageServer\Core\Workspace\Workspace;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Reads documents from the in-memory workspace state.
 */
final class WorkspaceDocumentLocator implements TextDocumentLocatorInterface
{
    public function __construct(private readonly Workspace $workspace)
    {
    }

    public function get(string $uri): TextDocumentItem
    {
        return $this->workspace->get($uri);
    }
}
