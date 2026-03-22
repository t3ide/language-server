<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

enum ErrorCode: int
{
    case ParseError = -32700;
    case InvalidRequest = -32600;
    case MethodNotFound = -32601;
    case InvalidParams = -32602;
    case InternalError = -32603;
    case ServerErrorStart = -32099;
    case ServerErrorEnd = -32000;
    case ServerNotInitialized = -32002;
    case UnknownErrorCode = -32001;

    case RequestCancelled = -32800;
    case ContentModified = -32801;
    case ServerCancelled = -32802;
    case RequestFailed = -32803;
}
