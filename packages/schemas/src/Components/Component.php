<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Sylament\Schemas\Components\Concerns\BelongsToContainer;
use Sylament\Schemas\Components\Concerns\BelongsToRecord;
use Sylament\Schemas\Components\Concerns\CanAccessProperties;
use Sylament\Schemas\Components\Concerns\CanBeDisabled;
use Sylament\Schemas\Components\Concerns\CanBeGridContainer;
use Sylament\Schemas\Components\Concerns\CanBeHidden;
use Sylament\Schemas\Components\Concerns\CanBeRepeated;
use Sylament\Schemas\Components\Concerns\Cloneable;
use Sylament\Schemas\Components\Concerns\HasActions;
use Sylament\Schemas\Components\Concerns\HasChildComponents;
use Sylament\Schemas\Components\Concerns\HasColumns;
use Sylament\Schemas\Components\Concerns\HasEntryWrapper;
use Sylament\Schemas\Components\Concerns\HasFieldWrapper;
use Sylament\Schemas\Components\Concerns\HasGap;
use Sylament\Schemas\Components\Concerns\HasHeadings;
use Sylament\Schemas\Components\Concerns\HasId;
use Sylament\Schemas\Components\Concerns\HasInlineLabel;
use Sylament\Schemas\Components\Concerns\HasKey;
use Sylament\Schemas\Components\Concerns\HasNullableBranch;
use Sylament\Schemas\Components\Concerns\HasState;
use Sylament\Schemas\Components\Concerns\HasStateBindingModifiers;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Sylament\Support\Components\Concerns\CanGrow;
use Sylament\Support\Components\Concerns\CanOrderColumns;
use Sylament\Support\Components\Concerns\CanSpanColumns;
use Sylament\Support\Components\Concerns\HasExtraAttributes;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Evaluation\ClosureParameter;
use Twig\Environment;

class Component extends ViewComponent
{
    use BelongsToContainer;
    use BelongsToRecord;
    use CanAccessProperties;
    use CanBeDisabled;
    use CanBeGridContainer;
    use CanBeHidden;
    use CanBeRepeated;
    use CanGrow;
    use CanOrderColumns;
    use CanSpanColumns;
    use Cloneable;
    use HasActions;
    use HasChildComponents;
    use HasColumns;
    use HasEntryWrapper;
    use HasExtraAttributes;
    use HasFieldWrapper;
    use HasGap;
    use HasHeadings;
    use HasId;
    use HasInlineLabel;
    use HasKey;
    use HasNullableBranch;
    use HasState;
    use HasStateBindingModifiers;

    protected string $evaluationIdentifier = 'component';

    public function render(Environment $twig): ?string
    {
        if ($this instanceof HasValidationConstraints && isset($this->container)) {
            $schema = $this->container;

            while (($component = $schema->getParentComponent()) instanceof self) {
                $component->refuseFieldInChildSchema($this, $schema);
                $schema = $component->getContainer();
            }
        }

        return parent::render($twig);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getExtraTemplateData(): array
    {
        return [
            ...parent::getExtraTemplateData(),
            'get' => $this->makeGetUtility(),
            'operation' => isset($this->container) ? $this->container->getOperationOrNull() : null,
            'record' => $this->getRecord(),
        ];
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'get' => ClosureParameter::make($this->makeGetUtility()),
            'set' => ClosureParameter::make($this->makeSetUtility()),
            'state' => ClosureParameter::make($this->getState()),
            'rawState' => ClosureParameter::make($this->getRawState()),
            'liveComponent' => ClosureParameter::make($this->getLiveComponent()),
            'parentRepeaterItemIndex' => ClosureParameter::make($this->getParentRepeaterItemIndex()),
            'record' => ClosureParameter::make($this->getRecord()),
            'context', 'operation' => isset($this->container)
                ? ClosureParameter::make($this->getContainer()->getOperation())
                : parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        $resolved = match ($parameterType) {
            Get::class => ClosureParameter::make($this->makeGetUtility()),
            Set::class => ClosureParameter::make($this->makeSetUtility()),
            default => null,
        };

        if ($resolved instanceof ClosureParameter) {
            return $resolved;
        }

        $record = $this->getRecord();

        if ($record instanceof $parameterType) {
            return ClosureParameter::make($record);
        }

        return parent::resolveDefaultClosureDependencyForEvaluationByType($parameterType);
    }
}
