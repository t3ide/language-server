<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Response;

class NullResponse extends Response
{
    public function __construct()
    {
        parent::__construct(null);
    }
}
