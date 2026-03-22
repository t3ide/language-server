<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Handler\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
class RpcNotificationMethod extends RpcMethod
{
}
