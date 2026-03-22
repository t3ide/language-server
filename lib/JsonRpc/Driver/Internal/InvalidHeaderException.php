<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Driver\Internal;

final class InvalidHeaderException extends \Exception
{
    /**
     * Thrown on header injection attempts.
     *
     * @param string $reason reason that can be used as HTTP response reason
     */
    public function __construct(string $reason, int $code = 0)
    {
        parent::__construct($reason, $code);
    }
}
