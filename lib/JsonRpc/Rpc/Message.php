<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Rpc;

use T3IDE\LanguageServerProtocol\Structure\LspBaseStructure;

abstract class Message implements \JsonSerializable
{
    public function __construct(public readonly string $version = '2.0')
    {
    }

    /**
     * @return array<string,mixed>
     */
    abstract public function toArray(): array;

    /**
     * @phpstan-assert int|string|null $id
     */
    protected static function validateId(mixed $id): void
    {
        if ((!is_int($id) && !is_string($id) && $id !== null)) {
            throw new \InvalidArgumentException('Invalid response message id', 1772977370);
        }
    }

    /**
     * @phpstan-assert int|string $id
     */
    protected static function validateIdAndNotNull(mixed $id): void
    {
        static::validateId($id);
        if ($id === null) {
            throw new \InvalidArgumentException('Invalid response message id', 1772977371);
        }
    }

    /**
     * @phpstan-assert string $method
     */
    protected static function validateMethod(mixed $method): void
    {
        if (!is_string($method)) {
            throw new \InvalidArgumentException('Invalid request message params', 1772978064);
        }
    }

    /**
     * @phpstan-assert array<array-key, mixed>|LspBaseStructure|null $params
     */
    protected static function validateParams(mixed $params): void
    {
        if (!is_array($params) && !$params instanceof LspBaseStructure && $params !== null) {
            throw new \InvalidArgumentException('Invalid request message params', 1772977856);
        }
    }

    /**
     * @phpstan-assert string $version
     */
    protected static function validateVersion(mixed $version): void
    {
        if (!is_string($version)) {
            throw new \InvalidArgumentException('Invalid response message version', 1772977369);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
