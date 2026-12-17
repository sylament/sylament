<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Actions\Action;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\EventListener\LivePagePathListener;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\ComponentStack;

use function Sylament\Support\filled;

/**
 * The user menu's dropdown, which for a signed-in user renders as `SimpleUserMenu`, the live host its items' actions run
 * on, and inside it lists that host's actions; where it draws no host, its account half lists the items that need none.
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

    public bool $live = true;

    /**
     * @var list<array<string, Action>>|null
     */
    private ?array $itemGroupsWithoutHost = null;

    public function __construct(
        #[Autowire(service: 'ux.twig_component.component_stack')]
        private readonly ComponentStack $componentStack,
        private readonly CurrentPanel $currentPanel,
        private readonly CurrentUser $currentUser,
        #[Autowire(service: 'sylament_panels.live_page_path_listener')]
        private readonly LivePagePathListener $pagePaths,
    ) {}

    /**
     * The live user menu the menu renders in, whose actions its items are, or null when the nearest action host is
     * another or there is none.
     *
     * @internal
     */
    public function getLiveComponent(): ?SimpleUserMenu
    {
        foreach ($this->componentStack as $mounted) {
            $component = $mounted->getComponent();

            if ($component instanceof InteractsWithActions) {
                return $component instanceof SimpleUserMenu ? $component : null;
            }
        }

        return null;
    }

    /**
     * Whether the menu renders as its live host, for a signed-in user of a panel whose menu is on and whose home its
     * live requests can post under, unless it is told not to be live or already renders inside its host.
     *
     * @internal
     */
    public function rendersLiveHost(): bool
    {
        $panel = $this->currentPanel->get();

        return $this->live
            && $panel?->hasUserMenu() === true
            && $this->currentUser->getUser() instanceof UserInterface
            && !$this->getLiveComponent() instanceof SimpleUserMenu
            && $this->pagePaths->readHomePagePath($panel) !== null;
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
