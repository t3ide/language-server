<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler;

use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

interface CanRegisterCapabilitiesInterface
{
    public function registerCapabilities(ServerCapabilities $capabilities): void;
}
