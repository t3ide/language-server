<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Event;

use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;

class WillShutdownEvent
{
    public function __construct(public readonly ServerRequestInterface $request)
    {
    }
}
