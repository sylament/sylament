<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Contracts\HasAffixActions;
use Sylament\Schemas\Components\Contracts\HasExtraItemActions;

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
            return $this->action;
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
        return $action->schemaComponent($this);
    }

    public function prepareActionGroup(ActionGroup $group): ActionGroup
    {
        return $group->schemaComponent($this);
    }

    public function hasAction(string $name): bool
    {
        return array_key_exists($name, $this->getActions());
    }
}
