<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\NotebookDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\DidSaveNotebookDocumentParams;

readonly class DidSaveNotebookDocumentEvent
{
    public function __construct(
        public DidSaveNotebookDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
