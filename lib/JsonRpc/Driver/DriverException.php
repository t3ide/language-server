<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Driver;

class DriverException extends \Exception
{
    public function __construct(
        private readonly JsonRpcDriver $driver,
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    final public function getDriver(): JsonRpcDriver
    {
        return $this->driver;
    }
}
