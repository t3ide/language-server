<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\TextDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\DidCloseTextDocumentParams;

readonly class DidCloseTextDocumentEvent
{
    public function __construct(
        public DidCloseTextDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
