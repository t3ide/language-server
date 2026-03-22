<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler\Attribute;

abstract class RpcMethod
{
    public function __construct(
        public readonly string $method,
        public readonly int $priority = 0,
        public readonly string $lsp = ''
    ) {
    }
}
