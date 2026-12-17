<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Actions\Action;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\ComponentStack;

use function Sylament\Support\filled;

/**
 * The user menu's dropdown, whose account half lists the actions of the live host that draws it, or, where none does,
 * the items that need no host.
 *
 * @internal the tag and its props are the promise, this class is how it finds its host
 */
#[AsTwigComponent(
    name: 'SylamentPanels:UserMenu',
    template: '@SylamentPanels/components/UserMenu/index.html.twig',
)]
class UserMenu
{
    public bool $hasThemeSwitcher = true;

    public string $defaultThemeMode = 'system';

    public string $position = 'topbar';

    public string $placement = 'bottom-end';

    public bool $teleport = false;

    /**
     * @var list<array<string, Action>>|null
     */
    private ?array $itemGroupsWithoutHost = null;

    public function __construct(
        #[Autowire(service: 'ux.twig_component.component_stack')]
        private readonly ComponentStack $componentStack,
        private readonly CurrentPanel $currentPanel,
    ) {}

    /**
     * The live topbar, sidebar or simple user menu the menu renders in, whose actions its items are, or null when the
     * nearest action host is none of them or there is none.
     *
     * @internal
     */
    public function getLiveComponent(): Topbar|Sidebar|SimpleUserMenu|null
    {
        foreach ($this->componentStack as $mounted) {
            $component = $mounted->getComponent();

            if ($component instanceof InteractsWithActions) {
                return ($component instanceof Topbar || $component instanceof Sidebar || $component instanceof SimpleUserMenu) ? $component : null;
            }
        }

        return null;
    }

    /**
     * The items the menu lists where no live host draws it, sorted: those of the panel's visible items that need no
     * host, a link, Sign out and the profile header.
     *
     * @return array<string, Action>
     *
     * @internal
     */
    public function getUserMenuItems(): array
    {
        return $this->sortUserMenuItems(array_merge(...$this->getUserMenuItemGroupsWithoutHost()));
    }

    /**
     * @internal
     */
    public function hasMultipleUserMenuItemGroups(): bool
    {
        return $this->currentPanel->get()?->hasMultipleUserMenuItemGroups() ?? false;
    }

    /**
     * Each group's items from sort zero up, of those {@see getUserMenuItems()} lists, once the panel has more than one
     * group.
     *
     * @return list<array<string, Action>>
     *
     * @internal
     */
    public function getUserMenuItemGroupsAfterTheme(): array
    {
        if (! $this->hasMultipleUserMenuItemGroups()) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn(array $group): array => $this->sortUserMenuItems(array_filter($group, static fn(Action $action): bool => $action->getSort() >= 0)),
            $this->getUserMenuItemGroupsWithoutHost(),
        )));
    }

    /**
     * @return list<array<string, Action>>
     */
    private function getUserMenuItemGroupsWithoutHost(): array
    {
        if ($this->itemGroupsWithoutHost !== null) {
            return $this->itemGroupsWithoutHost;
        }

        $groups = [];

        foreach ($this->currentPanel->get()?->getUserMenuItemGroups() ?? [] as $group) {
            $groups[] = array_filter(
                array_map(static fn(Action $action): Action => $action->getClone()->defaultTemplate(Action::GROUPED_TEMPLATE), $group),
                static fn(Action $action, string $key): bool => $action->isVisible() && (filled($action->getUrl()) || ($key === 'profile' && ! $action->hasAction())),
                ARRAY_FILTER_USE_BOTH,
            );
        }

        return $this->itemGroupsWithoutHost = $groups;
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
}
