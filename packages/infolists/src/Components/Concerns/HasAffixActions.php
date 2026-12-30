<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Support\Enums\Size;

use function Sylament\Support\wrap;

trait HasAffixActions
{
    /**
     * @var array<string, Action>|null
     */
    protected ?array $cachedSuffixActions = null;

    /**
     * @var array<Action|Closure>
     */
    protected array $suffixActions = [];

    /**
     * @var array<string, Action>|null
     */
    protected ?array $cachedPrefixActions = null;

    /**
     * @var array<Action|Closure>
     */
    protected array $prefixActions = [];

    public function prefixAction(Action|Closure $action): static
    {
        $this->prefixActions([$action]);

        return $this;
    }

    /**
     * @param array<Action|Closure> $actions
     */
    public function prefixActions(array $actions): static
    {
        $this->prefixActions = [
            ...$this->prefixActions,
            ...$actions,
        ];

        return $this;
    }

    public function suffixAction(Action|Closure $action): static
    {
        $this->suffixActions([$action]);

        return $this;
    }

    /**
     * @param array<Action|Closure> $actions
     */
    public function suffixActions(array $actions): static
    {
        $this->suffixActions = [
            ...$this->suffixActions,
            ...$actions,
        ];

        return $this;
    }

    /**
     * @return array<string, Action>
     */
    public function getPrefixActions(): array
    {
        return $this->cachedPrefixActions ?? $this->cachePrefixActions();
    }

    /**
     * @return array<string, Action>
     */
    public function cachePrefixActions(): array
    {
        $this->cachedPrefixActions = [];

        foreach ($this->prefixActions as $prefixAction) {
            foreach (wrap($this->evaluate($prefixAction)) as $action) {
                $this->cachedPrefixActions[$action->getName()] = $this->prepareAction(
                    $action
                        ->defaultSize(Size::Small)
                        ->defaultTemplate(Action::ICON_BUTTON_TEMPLATE),
                );
            }
        }

        return $this->cachedPrefixActions;
    }

    /**
     * @return array<string, Action>
     */
    public function getSuffixActions(): array
    {
        return $this->cachedSuffixActions ?? $this->cacheSuffixActions();
    }

    /**
     * @return array<string, Action>
     */
    public function cacheSuffixActions(): array
    {
        $this->cachedSuffixActions = [];

        foreach ($this->suffixActions as $suffixAction) {
            foreach (wrap($this->evaluate($suffixAction)) as $action) {
                $this->cachedSuffixActions[$action->getName()] = $this->prepareAction(
                    $action
                        ->defaultSize(Size::Small)
                        ->defaultTemplate(Action::ICON_BUTTON_TEMPLATE),
                );
            }
        }

        return $this->cachedSuffixActions;
    }
}
