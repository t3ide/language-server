<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\TextDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\DidSaveTextDocumentParams;

readonly class DidSaveTextDocumentEvent
{
    public function __construct(
        public DidSaveTextDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
