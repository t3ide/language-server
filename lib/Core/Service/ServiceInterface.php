<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Service;

/**
 * Represents a long-running optional language-server service.
 */
interface ServiceInterface
{
    public function name(): string;

    public function start(): void;

    public function stop(): void;

    public function isRunning(): bool;
}
