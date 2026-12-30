<?php

declare(strict_types=1);

namespace Sylament\Schemas;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\CanAccessAssociations;
use Sylament\Schemas\Components\Concerns\CanAccessProperties;
use Sylament\Schemas\Components\Concerns\HasColumns;
use Sylament\Schemas\Components\Concerns\HasGap;
use Sylament\Schemas\Components\Concerns\HasStateBindingModifiers;
use Sylament\Schemas\Concerns\BelongsToLiveComponent;
use Sylament\Schemas\Concerns\BelongsToParentComponent;
use Sylament\Schemas\Concerns\BelongsToRecord;
use Sylament\Schemas\Concerns\CanBeDisabled;
use Sylament\Schemas\Concerns\CanBeEmbeddedInParentComponent;
use Sylament\Schemas\Concerns\CanBeInline;
use Sylament\Schemas\Concerns\CanBeValidated;
use Sylament\Schemas\Concerns\CanModifyActions;
use Sylament\Schemas\Concerns\Cloneable;
use Sylament\Schemas\Concerns\HasChosenComponents;
use Sylament\Schemas\Concerns\HasComponents;
use Sylament\Schemas\Concerns\HasEntryWrapper;
use Sylament\Schemas\Concerns\HasFieldWrapper;
use Sylament\Schemas\Concerns\HasHeadings;
use Sylament\Schemas\Concerns\HasInlineLabels;
use Sylament\Schemas\Concerns\HasKey;
use Sylament\Schemas\Concerns\HasOperation;
use Sylament\Schemas\Concerns\HasState;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Support\Components\Concerns\HasAlignment;
use Sylament\Support\Components\Concerns\HasExtraAttributes;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Concerns\HasDefaultDataFormattingSettings;
use Sylament\Support\Contracts\HasDefaultDataFormattingSettings as HasDefaultDataFormattingSettingsContract;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Environment;
use Twig\Markup;

use function Sylament\Support\filled;

class Schema extends ViewComponent implements HasDefaultDataFormattingSettingsContract
{
    use BelongsToLiveComponent;
    use BelongsToParentComponent;
    use BelongsToRecord;
    use CanAccessAssociations;
    use CanAccessProperties;
    use CanBeDisabled;
    use CanBeEmbeddedInParentComponent;
    use CanBeInline;
    use CanBeValidated;
    use CanModifyActions;
    use Cloneable;
    use HasAlignment;
    use HasChosenComponents;
    use HasColumns {
        getAllColumns as private getOwnAllColumns;
    }
    use HasComponents;
    use HasDefaultDataFormattingSettings;
    use HasEntryWrapper;
    use HasExtraAttributes;
    use HasFieldWrapper;
    use HasGap;
    use HasHeadings;
    use HasInlineLabels;
    use HasKey;
    use HasOperation;
    use HasState;
    use HasStateBindingModifiers;

    protected string $evaluationIdentifier = 'schema';

    protected string $template = '@SylamentSchemas/partials/Schema/index.html.twig';

    public static function make(?InteractsWithSchemas $liveComponent = null): static
    {
        $schema = static::newInstance();

        $schema->liveComponent($liveComponent);

        $schema->configure();

        return $schema;
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'container' => ClosureParameter::make($this),
            'liveComponent' => ClosureParameter::make($this->liveComponent),
            'record' => ClosureParameter::make($this->getRecord()),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        $record = $this->getRecord();

        if ($record instanceof $parameterType) {
            return ClosureParameter::make($record);
        }

        return parent::resolveDefaultClosureDependencyForEvaluationByType($parameterType);
    }

    public function isLive(): bool
    {
        return $this->evaluate($this->isLive) ?? $this->getParentComponent()?->isLive() ?? false;
    }

    public function isLiveOnBlur(): bool
    {
        if ($this->evaluate($this->isLive) !== null) {
            return $this->isLiveOnBlur;
        }

        return $this->getParentComponent()?->isLiveOnBlur() ?? false;
    }

    public function isLiveDebounced(): bool
    {
        if ($this->isLiveOnBlur) {
            return false;
        }

        if (filled($this->liveDebounce)) {
            return true;
        }

        return $this->getParentComponent()?->isLiveDebounced() ?? false;
    }

    public function getLiveDebounce(): int|string|null
    {
        if ($this->isLiveOnBlur) {
            return null;
        }

        if (filled($this->liveDebounce)) {
            return $this->liveDebounce;
        }

        return $this->getParentComponent()?->getLiveDebounce();
    }

    public function hasGap(): bool
    {
        return $this->evaluate($this->hasGap)
            ?? $this->getParentComponent()?->hasGap()
            ?? true;
    }

    public function isDense(): bool
    {
        $isDense = $this->evaluate($this->isDense);
        if ($isDense !== null) {
            return $isDense;
        }

        if ($this->isInline()) {
            return true;
        }

        return $this->getParentComponent()?->isDense() ?? false;
    }

    /**
     * @return array<string, ?int>
     */
    public function getAllColumns(): array
    {
        return $this->getParentComponent()?->getAllColumns() ?? $this->getOwnAllColumns();
    }

    protected function getParentDataFormattingSettings(): ?HasDefaultDataFormattingSettingsContract
    {
        return $this->getParentComponent()?->getContainer();
    }

    /**
     * Tell the browser to drop whatever client-side state the components of this schema
     * hold — an open tab, a wizard step — and return to the state the server renders.
     */
    public function dispatchClientSideStateReset(): void
    {
        $this->getLiveComponent()->dispatchBrowserEvent('sy:reset-schema-component-state', [
            'schemaKey' => $this->getKey(),
        ]);
    }

    public function render(Environment $twig): ?string
    {
        if ($this->getComponents(withHidden: false) === []) {
            return null;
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
            'visibleChildren' => array_map(
                static fn(Component|Action|ActionGroup $childComponent): array => [
                    'component' => $childComponent,
                    'isAction' => ($childComponent instanceof Action) || ($childComponent instanceof ActionGroup),
                ],
                $this->getComponents(withHidden: false),
            ),
        ];
    }

    /**
     * @param array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components
     */
    public static function start(array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components): static
    {
        return static::make()
            ->components($components)
            ->alignStart();
    }

    /**
     * @param array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components
     */
    public static function end(array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components): static
    {
        return static::make()
            ->components($components)
            ->alignEnd();
    }

    /**
     * @param array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components
     */
    public static function center(array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components): static
    {
        return static::make()
            ->components($components)
            ->alignCenter();
    }

    /**
     * @param array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components
     */
    public static function between(array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components): static
    {
        return static::make()
            ->components($components)
            ->alignBetween();
    }
}
