<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\NotebookDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\DidChangeNotebookDocumentParams;

readonly class DidChangeNotebookDocumentEvent
{
    public function __construct(
        public DidChangeNotebookDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
