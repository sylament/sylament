<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Contracts\HasAffixActions;
use Sylament\Schemas\Components\Contracts\HasExtraItemActions;
use WeakMap;

use function Sylament\Support\blank;
use function Sylament\Support\wrap;

trait HasActions
{
    /**
     * @var array<string, Action>|null
     */
    protected ?array $cachedActions = null;

    /**
     * @var array<Action|Closure>
     */
    protected array $actions = [];

    protected ?Action $action = null;

    /**
     * @param array<Action|Closure> $actions
     */
    public function registerActions(array $actions): static
    {
        $this->actions = [
            ...$this->actions,
            ...$actions,
        ];

        return $this;
    }

    public function action(?Action $action): static
    {
        $this->action = $action;

        if ($action instanceof Action) {
            $this->registerActions([$action]);
        }

        return $this;
    }

    /**
     * @param string|array<string>|null $name
     */
    public function getAction(string|array|null $name = null): ?Action
    {
        $actions = $this->getActions();

        if (blank($name)) {
            // The prepared action is a clone where the action was already bound to another component.
            return $this->action instanceof Action
                ? ($actions[$this->action->getName()] ?? $this->prepareAction($this->action))
                : null;
        }

        $modalActionNames = [];

        if (is_string($name) && str_contains($name, '.')) {
            $name = explode('.', $name);
        }

        if (is_array($name)) {
            $modalActionNames = $name;
            $name = array_shift($modalActionNames);
        }

        if ($name === null) {
            return null;
        }

        $action = $actions[$name] ?? null;

        if (!$action instanceof Action) {
            return null;
        }

        foreach ($modalActionNames as $modalActionName) {
            // Security: a client names the whole path in one frame, so a modal action is reached only through a parent it could use.
            if ($action->isDisabled() || ! $action->isAuthorized()) {
                return null;
            }

            $action = $action->getModalAction($modalActionName);

            if (!$action instanceof Action) {
                return null;
            }
        }

        return $action;
    }

    /**
     * @return array<string, Action>
     */
    public function getActions(): array
    {
        return $this->cachedActions ??= $this->cacheActions();
    }

    /**
     * @return array<string, Action>
     */
    public function cacheActions(): array
    {
        $this->cachedActions = [];

        foreach ($this->getDefaultActions() as $defaultAction) {
            foreach (wrap($this->evaluate($defaultAction)) as $action) {
                $this->cachedActions[$action->getName()] = $this->prepareAction($action);
            }
        }

        if ($this instanceof HasAffixActions) {
            $this->cachedActions = [
                ...$this->cachedActions,
                ...$this->getPrefixActions(),
                ...$this->getSuffixActions(),
            ];
        }

        if ($this instanceof HasExtraItemActions) {
            $this->cachedActions = [
                ...$this->cachedActions,
                ...$this->getExtraItemActions(),
            ];
        }

        foreach ($this->actions as $registeredAction) {
            foreach (wrap($this->evaluate($registeredAction)) as $action) {
                $this->cachedActions[$action->getName()] = $this->prepareAction($action);
            }
        }

        return $this->cachedActions;
    }

    /**
     * @return array<Action|Closure>
     */
    public function getDefaultActions(): array
    {
        return [];
    }

    public function prepareAction(Action $action): Action
    {
        if (($action->getBoundSchemaComponent() ?? $this) !== $this) {
            $action = $action->getClone();
        }

        return $action->schemaComponent($this);
    }

    public function prepareActionGroup(ActionGroup $group): ActionGroup
    {
        if (($group->getBoundSchemaComponent() ?? $this) !== $this) {
            $group = $group->getClone();
        }

        return $group->schemaComponent($this);
    }

    protected function cloneActions(): void
    {
        /** @var WeakMap<Action|ActionGroup, Action|ActionGroup> $clones */
        $clones = new WeakMap();

        $cloneEntry = static fn(mixed $entry): mixed => $entry instanceof Action || $entry instanceof ActionGroup
            ? $clones[$entry] ??= $entry->getClone()
            : $entry;
        $cloneAction = static function (Action|Closure $action) use ($cloneEntry): Action|Closure {
            $clone = $cloneEntry($action);

            return $clone instanceof Action || $clone instanceof Closure ? $clone : $action;
        };

        $this->actions = array_map($cloneAction, $this->actions);
        $mainAction = $cloneEntry($this->action);
        $this->action = $mainAction instanceof Action ? $mainAction : null;
        $this->cachedActions = null;

        foreach (['prefixActions', 'suffixActions', 'hintActions', 'extraItemActions', 'headerActions', 'footerActions'] as $property) {
            if (property_exists($this, $property) && is_array($this->{$property})) {
                $this->{$property} = array_map($cloneEntry, $this->{$property});
            }
        }

        foreach (['cachedPrefixActions', 'cachedSuffixActions', 'cachedExtraItemActions'] as $property) {
            if (property_exists($this, $property)) {
                $this->{$property} = null;
            }
        }
    }

    public function hasAction(string $name): bool
    {
        return array_key_exists($name, $this->getActions());
    }
}
