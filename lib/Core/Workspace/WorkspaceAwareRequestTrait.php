<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace;

use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

trait WorkspaceAwareRequestTrait
{
    protected function getWorkspace(ServerRequestInterface $request): ?Workspace
    {
        $workspace = $request->getClient()->getAttribute(LspClientAttributes::WORKSPACE);

        return $workspace instanceof Workspace ? $workspace : null;
    }
}
