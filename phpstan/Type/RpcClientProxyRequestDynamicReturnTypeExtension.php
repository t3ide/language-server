<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\PhpStan\Type;

use Amp\Future;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;

final class RpcClientProxyRequestDynamicReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private readonly RequestResultTypeResolver $requestResultTypeResolver)
    {
    }

    public function getClass(): string
    {
        return RpcClientProxy::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'request';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type
    {
        $argument = $methodCall->getArgs()[0] ?? null;
        if ($argument === null) {
            return $methodReflection->getVariants()[0]->getReturnType();
        }

        $methodNames = $scope->getType($argument->value)->getConstantStrings();
        if (count($methodNames) !== 1) {
            return $methodReflection->getVariants()[0]->getReturnType();
        }

        return new GenericObjectType(Future::class, [
            $this->requestResultTypeResolver->resolve($methodNames[0]->getValue()),
        ]);
    }
}
