<?php

/**
 * This file is auto-generated.
 */

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event\Notifications\Workspace;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Structure\RenameFilesParams;

readonly class DidRenameFilesEvent
{
    public function __construct(
        public RenameFilesParams $parameter,
        public ServerRequestInterface $request,
    ) {
    }
}
