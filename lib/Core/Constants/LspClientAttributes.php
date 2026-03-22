<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Constants;

class LspClientAttributes
{
    public const INITIALIZED = 'lsp.initialized';
    public const REQUEST_TRACKER = 'lsp.requestTracker';
    public const SERVER_INFO = 'lsp.serverInfo';
    public const WORKSPACE = 'lsp.workspace';
    public const INITIALIZE_PARAMS = 'lsp.initializeParams';
    public const TRACE_LEVEL = 'lsp.traceLevel';
}
