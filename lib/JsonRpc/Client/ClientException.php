<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client;

use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;

class ClientException extends \Exception
{
    public function __construct(
        private readonly ClientSessionInterface $client,
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    final public function getClient(): ClientSessionInterface
    {
        return $this->client;
    }
}
