<?php

declare(strict_types=1);

namespace Sylament\Support\Concerns;

use Closure;
use ReflectionFunction;
use ReflectionParameter;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Evaluation\Invoker;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Contracts\Service\Attribute\Required;

trait EvaluatesClosures
{
    protected string $evaluationIdentifier;

    private Invoker $invoker;

    #[Required]
    public function setInvoker(Invoker $invoker): void
    {
        $this->invoker = $invoker;
    }

    public function getInvoker(): Invoker
    {
        return $this->invoker ??= new Invoker(new Container(), privateServiceIds: []);
    }

    /**
     * @template T
     * @param T|Closure $value
     * @param array<string, mixed> $namedInjections
     * @param array<class-string, mixed> $typedInjections
     * @return T
     */
    public function evaluate(mixed $value, array $namedInjections = [], array $typedInjections = []): mixed
    {
        if (!$value instanceof Closure) {
            return $value;
        }

        return $this->getInvoker()->call(
            $value,
            $namedInjections,
            $typedInjections,
            $this->resolveClosureDependencyForEvaluation(...),
            $this::class,
        );
    }

    protected function evaluationValueIsFunctionAndHasParameter(mixed $value, string $parameterName): bool
    {
        if (!$value instanceof Closure) {
            return false;
        }

        return array_any(new ReflectionFunction($value)->getParameters(), fn(ReflectionParameter $parameter): bool => $parameter->getName() === $parameterName);
    }

    protected function resolveClosureDependencyForEvaluation(string $parameterName, ?string $parameterType): ?ClosureParameter
    {
        $resolvedByName = $this->resolveDefaultClosureDependencyForEvaluationByName($parameterName);

        if ($resolvedByName instanceof ClosureParameter) {
            return $resolvedByName;
        }

        $isNamedAsInstance = isset($this->evaluationIdentifier) && $parameterName === $this->evaluationIdentifier;
        $isTypedAsInstance = $parameterType !== null && is_a($this, $parameterType);

        // Asked before the types, because a resolver by type may read the record, whose closure may query.
        if ($isNamedAsInstance && $isTypedAsInstance) {
            return ClosureParameter::make($this);
        }

        if ($parameterType !== null) {
            $resolvedByType = $this->resolveDefaultClosureDependencyForEvaluationByType($parameterType);

            if ($resolvedByType instanceof ClosureParameter) {
                return $resolvedByType;
            }
        }

        return $isNamedAsInstance || $isTypedAsInstance ? ClosureParameter::make($this) : null;
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return null;
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        return null;
    }
}
