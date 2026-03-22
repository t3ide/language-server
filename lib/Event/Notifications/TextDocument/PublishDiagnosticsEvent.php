<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\TextDocument;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\PublishDiagnosticsParams;

readonly class PublishDiagnosticsEvent
{
    public function __construct(
        public PublishDiagnosticsParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
