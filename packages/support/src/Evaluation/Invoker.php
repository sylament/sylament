<?php

declare(strict_types=1);

namespace Sylament\Support\Evaluation;

use Closure;
use LogicException;
use ReflectionClass;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;
use Sylament\Support\Components\Component;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @internal the engine behind `evaluate()`
 */
class Invoker
{
    public function __construct(
        private readonly ContainerInterface $container,
    ) {
    }

    /**
     * @param array<string, mixed> $namedInjections
     * @param array<class-string, mixed> $typedInjections
     */
    public function call(
        callable $callable,
        array $namedInjections = [],
        array $typedInjections = [],
        ?callable $resolveParameter = null,
        ?string $context = null,
    ): mixed {
        $reflection = $this->getCallableReflection($callable);

        $args = [];

        foreach ($reflection->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $namedInjections)) {
                $injection = $namedInjections[$name];
                $args[] = $injection instanceof Closure ? $injection() : $injection;
                continue;
            }

            $typeName = $this->getParameterClassName($parameter);

            if ($typeName !== null && array_key_exists($typeName, $typedInjections)) {
                $injection = $typedInjections[$typeName];
                $args[] = $injection instanceof Closure ? $injection() : $injection;
                continue;
            }

            if ($resolveParameter !== null) {
                $resolvedParameter = $resolveParameter($name, $typeName);
                if ($resolvedParameter instanceof ClosureParameter) {
                    $args[] = $resolvedParameter->getValue();
                    continue;
                }
            }

            if ($parameter->isVariadic()) {
                continue;
            }

            if ($typeName !== null && $this->container->has($typeName)) {
                $args[] = $this->container->get($typeName);
                continue;
            }

            if ($typeName !== null && $this->isPrivateService($typeName)) {
                $closure = $context === null ? 'A closure' : "The closure for [{$context}]";

                throw new LogicException("{$closure} asks for {$typeName} \${$name}, a private service; closures resolve only public services: inject it into the constructor of the class that defines the closure and use it through \$this there.");
            }

            if ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
                continue;
            }

            if ($parameter->isOptional() || $parameter->allowsNull()) {
                $args[] = null;
                continue;
            }

            if ($context !== null) {
                throw new RuntimeException("An attempt was made to evaluate a closure for [{$context}], but [\${$name}] was unresolvable.");
            }

            throw new RuntimeException($typeName === null
                ? "Cannot resolve parameter \${$name}"
                : "Cannot resolve parameter {$typeName} \${$name}");
        }

        return $callable(...$args);
    }

    private function isPrivateService(string $typeName): bool
    {
        return $this->container instanceof Container
            && !is_a($typeName, Component::class, true)
            && isset($this->container->getRemovedIds()[$typeName]);
    }

    private function getParameterClassName(ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        $name = $type->getName();

        $class = $parameter->getDeclaringClass();

        if (!$class instanceof ReflectionClass) {
            return $name;
        }

        if ($name === 'self') {
            return $class->getName();
        }

        if ($name === 'parent') {
            $parent = $class->getParentClass();

            return $parent === false ? $name : $parent->getName();
        }

        return $name;
    }

    private function getCallableReflection(callable $callable): ReflectionFunctionAbstract
    {
        if (is_array($callable)) {
            return new ReflectionMethod($callable[0], $callable[1]);
        }

        if ($callable instanceof Closure) {
            return new ReflectionFunction($callable);
        }

        if (is_object($callable)) {
            return new ReflectionMethod($callable, '__invoke');
        }

        if (is_string($callable)) {
            return str_contains($callable, '::')
                ? ReflectionMethod::createFromMethodName($callable)
                : new ReflectionFunction($callable);
        }

        throw new RuntimeException('Cannot reflect callable of type ' . get_debug_type($callable));
    }
}
