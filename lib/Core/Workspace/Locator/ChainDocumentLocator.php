<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace\Locator;

use T3IDE\LanguageServer\Core\Workspace\UnknownDocumentException;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Resolves documents by querying multiple locators in order.
 */
final class ChainDocumentLocator implements TextDocumentLocatorInterface
{
    /**
     * @param list<TextDocumentLocatorInterface> $locators
     */
    public function __construct(private readonly array $locators)
    {
    }

    public function get(string $uri): TextDocumentItem
    {
        foreach ($this->locators as $locator) {
            try {
                return $locator->get($uri);
            } catch (UnknownDocumentException) {
            }
        }

        throw new UnknownDocumentException($uri);
    }
}
