<?php

declare(strict_types=1);

namespace Sylament\Panels\Concerns;

use Sylament\Actions\Action;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\CurrentPanel;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;

/**
 * The user menu of a live host, whose items are actions the host caches under their names, so a click on one mounts it
 * on the host that drew it.
 */
trait HasUserMenu
{
    /**
     * @var array<string, Action>|null
     */
    protected ?array $cachedUserMenuItems = null;

    /**
     * @var list<array<string, Action>>
     */
    protected array $cachedUserMenuItemGroupsAfterTheme = [];

    private ?CurrentUser $userMenuCurrentUser = null;

    /**
     * @internal
     */
    #[Required]
    public function setUserMenuCurrentUser(CurrentUser $currentUser): void
    {
        $this->userMenuCurrentUser = $currentUser;
    }

    /**
     * Caches the menu's actions on every live request, before the host resolves the actions it holds mounted.
     */
    #[PostHydrate(priority: 20)]
    public function bootHasUserMenu(): void
    {
        // Security: a guest's live request finds none of the menu's actions to mount, whatever name it sends.
        if ($this->userMenuCurrentUser?->getUser() === null) {
            return;
        }

        if (! ($this->getBelongingPanel()->get()?->hasUserMenu() ?? false)) {
            return;
        }

        $this->getUserMenuItems();
    }

    /**
     * @return list<array<string, Action>>
     */
    public function getUserMenuItemGroupsAfterTheme(): array
    {
        $this->getUserMenuItems();

        return $this->cachedUserMenuItemGroupsAfterTheme;
    }

    public function hasMultipleUserMenuItemGroups(): bool
    {
        return $this->getBelongingPanel()->get()?->hasMultipleUserMenuItemGroups() ?? false;
    }

    /**
     * @return array<string, Action>
     */
    public function getUserMenuItems(): array
    {
        if ($this->cachedUserMenuItems !== null) {
            return $this->cachedUserMenuItems;
        }

        $panel = $this->getBelongingPanel()->get();
        $groups = [];
        $copies = [];

        foreach ($panel?->getUserMenuItemGroups() ?? [] as $group) {
            // Security: a panel outlives its request in a worker, so each request mounts its own (shallow) copies, and no user's arguments or data on an item reach the next.
            $groups[] = array_map(static function (Action $action) use (&$copies): Action {
                return $copies[spl_object_id($action)] ??= $action->getClone();
            }, $group);
        }

        $items = $this->sortUserMenuItems(array_filter(array_merge(...$groups), static fn(Action $action): bool => $action->isVisible()));

        foreach ($items as $action) {
            $action->defaultTemplate(Action::GROUPED_TEMPLATE);

            $this->cacheAction($action);
        }

        if ($panel?->hasMultipleUserMenuItemGroups() ?? false) {
            $this->cachedUserMenuItemGroupsAfterTheme = array_values(array_filter(array_map(
                fn(array $group): array => $this->sortUserMenuItems(array_filter($group, static fn(Action $action): bool => $action->isVisible() && ($action->getSort() >= 0))),
                $groups,
            )));
        }

        if ($items === []) {
            return [];
        }

        return $this->cachedUserMenuItems = $items;
    }

    /**
     * @param array<string, Action> $items
     *
     * @return array<string, Action>
     */
    private function sortUserMenuItems(array $items): array
    {
        uasort($items, static fn(Action $a, Action $b): int => $a->getSort() <=> $b->getSort());

        return $items;
    }

    abstract private function getBelongingPanel(): CurrentPanel;
}
