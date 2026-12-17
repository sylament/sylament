<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Navigation\NavigationItem;
use Symfony\Component\Translation\TranslatableMessage;

trait HasUserMenu
{
    protected UserMenuPosition|Closure|null $userMenuPosition = null;

    protected bool|Closure $hasUserMenu = true;

    /**
     * @var array<int|string, NavigationItem|Closure>
     */
    protected array $userMenuItems = [];

    public function userMenu(bool|Closure $condition = true, UserMenuPosition|Closure|null $position = null): static
    {
        $this->hasUserMenu = $condition;
        $this->userMenuPosition = $position;

        return $this;
    }

    /**
     * @param array<int|string, NavigationItem|Closure> $items
     */
    public function userMenuItems(array $items): static
    {
        $this->userMenuItems = [...$this->userMenuItems, ...$items];

        return $this;
    }

    public function hasUserMenu(): bool
    {
        return (bool) $this->evaluate($this->hasUserMenu);
    }

    public function getUserMenuPosition(): UserMenuPosition
    {
        return $this->evaluate($this->userMenuPosition) ?? ($this->hasTopbar() ? UserMenuPosition::Topbar : UserMenuPosition::Sidebar);
    }

    /**
     * The visible items in menu order, keyed by name: the profile item first and the logout item last unless the
     * application sorts them elsewhere. The default profile item has no label, the menu names the signed-in user there.
     *
     * @return array<int|string, NavigationItem>
     */
    public function getUserMenuItems(): array
    {
        $items = [];

        foreach ($this->userMenuItems as $key => $item) {
            if (in_array($key, ['profile', 'account'], true)) {
                $items['profile'] = $this->resolveUserMenuItem($key, $item, $this->getUserProfileMenuItem());

                continue;
            }

            if ($key === 'logout') {
                $items['logout'] = $this->resolveUserMenuItem($key, $item, $this->getUserLogoutMenuItem());

                continue;
            }

            $items[$key] = $this->resolveUserMenuItem($key, $item);
        }

        $items += ['profile' => $this->getUserProfileMenuItem(), 'logout' => $this->getUserLogoutMenuItem()];

        $items = array_filter($items, static fn(NavigationItem $item): bool => $item->isVisible());
        uasort($items, static fn(NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

        return $items;
    }

    protected function getUserProfileMenuItem(): NavigationItem
    {
        return NavigationItem::make()
            ->label('')
            ->icon('heroicons:user-circle')
            ->sort(PHP_INT_MIN);
    }

    protected function getUserLogoutMenuItem(): NavigationItem
    {
        return NavigationItem::make(new TranslatableMessage('layout.actions.logout.label', [], 'sylament-panels'))
            ->icon('heroicons:arrow-left-end-on-rectangle')
            ->sort(PHP_INT_MAX);
    }

    private function resolveUserMenuItem(int|string $key, NavigationItem|Closure $item, ?NavigationItem $default = null): NavigationItem
    {
        $resolved = $item instanceof Closure ? $this->evaluate($item, $default instanceof NavigationItem ? ['action' => $default, 'item' => $default] : []) : $item;
        $resolved ??= $default;

        if (! $resolved instanceof NavigationItem) {
            throw new LogicException(sprintf('The user menu item "%s" is no %s: a closure there returns one.', $key, NavigationItem::class));
        }

        return $resolved;
    }
}
