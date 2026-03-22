<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\TextDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\WillSaveTextDocumentParams;

readonly class WillSaveTextDocumentEvent
{
    public function __construct(
        public WillSaveTextDocumentParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
