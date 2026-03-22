<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\Workspace;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\CreateFilesParams;

readonly class DidCreateFilesEvent
{
    public function __construct(
        public CreateFilesParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
