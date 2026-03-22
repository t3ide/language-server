<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\PhpStan\Type;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;

final class ClientSessionDynamicReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    /**
     * @param array<string, string> $clientSessionGetAttributeMapping
     */
    public function __construct(private array $clientSessionGetAttributeMapping, private readonly TypeStringResolver $typeStringResolver)
    {
    }

    public function getClass(): string
    {
        return ClientSessionInterface::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'getAttribute';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type
    {
        $argument = $methodCall->getArgs()[0] ?? null;
        $defaultArgument = $methodCall->getArgs()[1] ?? null;

        if ($argument === null) {
            $type = $methodReflection->getVariants()[0]->getReturnType();

            if ($defaultArgument === null) {
                return $type;
            }

            return TypeCombinator::union($type, $scope->getType($defaultArgument->value));
        }

        $argumentType = $scope->getType($argument->value);
        $constantStrings = $argumentType->getConstantStrings();

        if ($constantStrings === []) {
            $type = $methodReflection->getVariants()[0]->getReturnType();

            if ($defaultArgument === null) {
                return $type;
            }

            return TypeCombinator::union($type, $scope->getType($defaultArgument->value));
        }

        $types = [];

        foreach ($constantStrings as $constantString) {
            $key = $constantString->getValue();

            if (!isset($this->clientSessionGetAttributeMapping[$key])) {
                continue;
            }

            $types[] = $this->typeStringResolver->resolve(
                $this->clientSessionGetAttributeMapping[$key]
            );
        }

        if ($types === []) {
            $type = $methodReflection->getVariants()[0]->getReturnType();

            if ($defaultArgument === null) {
                return $type;
            }

            return TypeCombinator::union($type, $scope->getType($defaultArgument->value));
        }

        $type = TypeCombinator::union(...$types);

        if ($defaultArgument === null) {
            return TypeCombinator::addNull($type);
        }

        return TypeCombinator::union($type, $scope->getType($defaultArgument->value));
    }
}
