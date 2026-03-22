<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\PhpStan\Type;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use T3IDE\LanguageServerProtocol\Request\RequestDefinitions;

final class RequestResultTypeResolver
{
    public function __construct(private readonly TypeStringResolver $typeStringResolver)
    {
    }

    public function resolve(string $method): Type
    {
        $requestDefinition = RequestDefinitions::REQUESTS_MAPPING[$method] ?? null;
        if (!is_array($requestDefinition)) {
            return new MixedType();
        }

        $resultType = $requestDefinition['result'] ?? null;
        if (!is_string($resultType)) {
            return new MixedType();
        }

        return $this->typeStringResolver->resolve($resultType === 'array' ? 'array<mixed>' : $resultType);
    }
}
