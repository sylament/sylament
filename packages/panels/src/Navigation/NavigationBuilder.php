<?php

declare(strict_types=1);

namespace Sylament\Panels\Navigation;

class NavigationBuilder
{
    /**
     * @var array<NavigationGroup>
     */
    protected array $groups = [];

    /**
     * @var array<NavigationItem>
     */
    protected array $items = [];

    /**
     * @param array<NavigationItem> $items
     */
    public function group(NavigationGroup|string $group, array $items = [], ?bool $collapsible = null): static
    {
        if ($group instanceof NavigationGroup) {
            $this->groups[] = $group;

            return $this;
        }

        $this->groups[] = NavigationGroup::make($group)
            ->items($items)
            ->collapsible($collapsible);

        return $this;
    }

    public function item(NavigationItem $item): static
    {
        $this->items[] = $item;

        return $this;
    }

    /**
     * @param array<NavigationGroup> $groups
     */
    public function groups(array $groups): static
    {
        $this->groups = [...$this->groups, ...$groups];

        return $this;
    }

    /**
     * @param array<NavigationItem> $items
     */
    public function items(array $items): static
    {
        $this->items = [...$this->items, ...$items];

        return $this;
    }

    /**
     * @return array<NavigationGroup>
     */
    public function getNavigation(): array
    {
        $items = array_values(array_filter($this->items, static fn (NavigationItem $item): bool => $item->isVisible()));

        $groups = [];

        foreach ($this->groups as $group) {
            $visibleGroupItems = array_values(array_filter($group->getItems(), static fn (NavigationItem $item): bool => $item->isVisible()));

            if ($visibleGroupItems === []) {
                continue;
            }

            $groups[] = (clone $group)->items($visibleGroupItems);
        }

        if ($items !== []) {
            array_unshift($groups, NavigationGroup::make()->items($items));
        }

        return $groups;
    }
}
