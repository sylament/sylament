<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Contracts\HasIcon;
use Sylament\Support\Contracts\HasLabel;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use UnitEnum;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait HasNavigation
{
    /**
     * @var array<string|int, NavigationGroup|string|TranslatableInterface>
     */
    protected array $navigationGroups = [];

    /**
     * @var array<NavigationItem>
     */
    protected array $navigationItems = [];

    protected Closure|bool $navigationBuilder = true;

    private ?ResourceRegistry $resourceRegistry = null;

    #[Required]
    public function setResourceRegistry(ResourceRegistry $resourceRegistry): void
    {
        $this->resourceRegistry = $resourceRegistry;
    }

    public function navigation(Closure|bool $builder = true): static
    {
        $this->navigationBuilder = $builder;

        return $this;
    }

    /**
     * @return array<NavigationGroup>
     */
    public function buildNavigation(): array
    {
        $resolved = $this->resolveNavigationBuilder();

        return $resolved instanceof NavigationBuilder ? $resolved->getNavigation() : [];
    }

    /**
     * @param array<string|int, NavigationGroup|string|TranslatableInterface>|class-string<UnitEnum> $groups
     */
    public function navigationGroups(array|string $groups): static
    {
        if (is_string($groups)) {
            if (! enum_exists($groups)) {
                throw new LogicException(sprintf('Enum class [%s] does not exist for navigation groups.', $groups));
            }

            $cases = [];

            foreach ($groups::cases() as $case) {
                $cases[$case->name] = NavigationGroup::fromEnum($case);
            }

            $groups = $cases;
        }

        $this->navigationGroups = [...$this->navigationGroups, ...$groups];

        return $this;
    }

    /**
     * @param array<NavigationItem> $items
     */
    public function navigationItems(array $items): static
    {
        $this->navigationItems = [...$this->navigationItems, ...$items];

        return $this;
    }

    /**
     * @return array<string|int, NavigationGroup|string>
     */
    public function getNavigationGroups(): array
    {
        return array_map(
            fn (NavigationGroup|string|TranslatableInterface $group): NavigationGroup|string => $group instanceof NavigationGroup ? $group : $this->translateText($group),
            $this->navigationGroups,
        );
    }

    /**
     * @return array<NavigationItem>
     */
    public function getNavigationItems(): array
    {
        return $this->navigationItems;
    }

    public function hasNavigation(): bool
    {
        return $this->resolveNavigationBuilder() !== false;
    }

    public function hasNavigationBuilder(): bool
    {
        return $this->resolveNavigationBuilder() instanceof NavigationBuilder;
    }

    /**
     * @return array<NavigationGroup>
     */
    public function getNavigation(): array
    {
        $builder = $this->resolveNavigationBuilder();

        $groups = $builder instanceof NavigationBuilder
            ? array_map($this->cloneNavigationGroup(...), $builder->getNavigation())
            : $this->assembleNavigation();

        $collapsibleFallback = $this->hasCollapsibleNavigationGroups();

        foreach ($groups as $group) {
            $group->collapsibleFallback($collapsibleFallback);
        }

        return $groups;
    }

    protected function resolveNavigationBuilder(): NavigationBuilder|bool
    {
        if (! $this->navigationBuilder instanceof Closure) {
            return $this->navigationBuilder;
        }

        $result = $this->evaluate($this->navigationBuilder, typedInjections: [
            NavigationBuilder::class => static fn (): NavigationBuilder => new NavigationBuilder(),
        ]);

        return $result instanceof NavigationBuilder ? $result : (bool) $result;
    }

    /**
     * @return array<class-string<Page>>
     */
    abstract public function getPages(): array;

    /**
     * @return array<class-string<Resource>>
     */
    abstract public function getResources(): array;

    abstract public function hasCollapsibleNavigationGroups(): bool;

    /**
     * @return array<NavigationGroup>
     */
    private function assembleNavigation(): array
    {
        $items = [];

        foreach ($this->getPages() as $page) {
            if (! $page::shouldRegisterNavigation()) {
                continue;
            }

            $items = [...$items, ...$page::getNavigationItems($this)];
        }

        foreach ($this->getResources() as $resourceClass) {
            $resource = $this->getResourceRegistry()->get($resourceClass);

            if (! $resource->shouldRegisterNavigation()) {
                continue;
            }

            if ($resource->getParentResourceRegistration() !== null) {
                continue;
            }

            $items = [...$items, ...$resource->getNavigationItems($this)];
        }

        $items = array_map($this->cloneNavigationItem(...), [...$items, ...$this->getNavigationItems()]);
        $items = array_values(array_filter($items, static fn (NavigationItem $item): bool => $item->isVisible()));
        usort($items, static fn (NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

        $buckets = [];

        foreach ($items as $item) {
            $group = $item->getGroup();
            $bucketKey = match (true) {
                $group instanceof UnitEnum => 'enum:' . $group::class . '::' . $group->name,
                blank($group) => '',
                default => 'string:' . $group,
            };

            $buckets[$bucketKey] ??= ['group' => $bucketKey === '' ? null : $group, 'items' => []];
            $buckets[$bucketKey]['items'][] = $item;
        }

        $registeredGroups = [];

        foreach ($this->getNavigationGroups() as $key => $group) {
            $registeredGroups[] = ['key' => $key, 'group' => $group];
        }

        $enumOrder = [];
        $groups = [];

        foreach ($buckets as $bucket) {
            $bucketItems = array_values(array_filter(
                $this->processParentNavigationItems($bucket['items']),
                static fn (NavigationItem $item): bool => $item->getChildItems() !== [] || filled($item->getUrl()),
            ));

            if ($bucketItems === []) {
                continue;
            }

            $groupName = $bucket['group'];

            if ($groupName === null) {
                $groups[] = [[0, 0, 0], NavigationGroup::make()->items($bucketItems)];

                continue;
            }

            $groupEnum = $groupName instanceof UnitEnum ? $groupName : null;
            $name = $groupEnum instanceof UnitEnum ? $groupEnum->name : $groupName;
            $registered = null;
            $position = null;

            foreach ($registeredGroups as $index => ['key' => $key, 'group' => $candidate]) {
                if ($key === $name || $candidate === $name || ($candidate instanceof NavigationGroup && (string) $candidate->getLabel() === $name)) {
                    $registered = $candidate;
                    $position = $index;

                    break;
                }
            }

            if ($registered instanceof NavigationGroup) {
                $group = clone $registered;
            } else {
                $group = NavigationGroup::make($registered ?? $name);

                if ($groupEnum instanceof HasLabel) {
                    $group->label($groupEnum->getLabel());
                } elseif ($groupEnum instanceof TranslatableInterface) {
                    $group->label($groupEnum);
                }

                if ($groupEnum instanceof HasIcon) {
                    $group->icon($groupEnum->getIcon());
                }
            }

            $sort = match (true) {
                $position !== null => [1, $position, 0],
                $groupEnum instanceof UnitEnum => [2, $enumOrder[$groupEnum::class] ??= count($enumOrder), (int) array_search($groupEnum, $groupEnum::cases(), true)],
                default => [3, 0, 0],
            };

            $groups[] = [$sort, $group->items($bucketItems)];
        }

        usort($groups, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return array_column($groups, 1);
    }

    /**
     * @param array<NavigationItem> $items
     *
     * @return array<NavigationItem>
     */
    private function processParentNavigationItems(array $items): array
    {
        $itemsByParent = [];

        foreach ($items as $item) {
            $itemsByParent[$item->getParentItem() ?? ''][] = $item;
        }

        $roots = $itemsByParent[''] ?? [];
        unset($itemsByParent['']);

        foreach ($itemsByParent as $parentKey => $children) {
            $parent = array_find($roots, static fn (NavigationItem $item): bool => $item->getKey() === (string) $parentKey || (string) $item->getLabel() === (string) $parentKey);

            if ($parent === null) {
                continue;
            }

            $mergedChildren = [...$parent->getChildItems(), ...$children];
            usort($mergedChildren, static fn (NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());
            $parent->childItems($mergedChildren);
        }

        return $roots;
    }

    private function cloneNavigationGroup(NavigationGroup $group): NavigationGroup
    {
        return (clone $group)->items(array_map($this->cloneNavigationItem(...), $group->getItems()));
    }

    private function cloneNavigationItem(NavigationItem $item): NavigationItem
    {
        $clone = clone $item;
        $childItems = $clone->getChildItems();

        if ($childItems !== []) {
            $clone->childItems(array_map($this->cloneNavigationItem(...), $childItems));
        }

        return $clone;
    }

    private function getResourceRegistry(): ResourceRegistry
    {
        return $this->resourceRegistry ?? throw new LogicException('Resource navigation needs the container-built panel — build panels through a PanelProvider.');
    }
}
