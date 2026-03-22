<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler\Attribute;

/**
 * Service tag to autoconfigure method handlers.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class AsMethodHandler
{
    public const TAG_NAME = 'lsp.method_handler';

    public function __construct()
    {
    }
}
