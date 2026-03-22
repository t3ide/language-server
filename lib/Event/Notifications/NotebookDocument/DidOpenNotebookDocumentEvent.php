<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\NotebookDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\DidOpenNotebookDocumentParams;

readonly class DidOpenNotebookDocumentEvent
{
    public function __construct(
        public DidOpenNotebookDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
