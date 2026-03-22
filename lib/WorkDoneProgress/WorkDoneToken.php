<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\WorkDoneProgress;

use Symfony\Component\Uid\Uuid;

final class WorkDoneToken
{
    public function __construct(private string $token)
    {
    }

    public function __toString(): string
    {
        return $this->token;
    }

    public static function generate(): self
    {
        return new self(Uuid::v4()->toString());
    }
}
