<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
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

    private ?PageResolver $pageResolver = null;

    #[Required]
    public function setResourceRegistry(ResourceRegistry $resourceRegistry): void
    {
        $this->resourceRegistry = $resourceRegistry;
    }

    /**
     * @internal
     */
    #[Required]
    public function setPageResolver(PageResolver $pageResolver): void
    {
        $this->pageResolver = $pageResolver;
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

        foreach ($groups as $group) {
            if ($group instanceof NavigationGroup && $group->getItems() !== []) {
                throw new LogicException(sprintf('The navigation group [%s] registered through navigationGroups() holds items(): a registered group takes its entries from the panel, so give each entry group() or build the navigation with navigation().', $group->getLabel()));
            }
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
            fn(NavigationGroup|string|TranslatableInterface $group): NavigationGroup|string => $group instanceof NavigationGroup ? $group : $this->translateText($group),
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
            NavigationBuilder::class => static fn(): NavigationBuilder => new NavigationBuilder(),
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
        $withheld = [];

        foreach ($this->getPages() as $page) {
            if (! $page::shouldRegisterNavigation() || ! $this->canAccessNavigationPage($page)) {
                $withheld[] = NavigationItem::make($page::getNavigationLabel())->key($page)->group($page::getNavigationGroup());

                continue;
            }

            $items = [...$items, ...$page::getNavigationItems($this)];
        }

        foreach ($this->getResources() as $resourceClass) {
            $resource = $this->getResourceRegistry()->get($resourceClass);

            if ($resource->getParentResourceRegistration() !== null) {
                continue;
            }

            if (! $resource->shouldRegisterNavigation() || ! $resource->canAccess()) {
                if ($resource->hasPage('index')) {
                    $withheld[] = NavigationItem::make($resource->getNavigationLabel())->key($resourceClass)->group($resource->getNavigationGroup());
                }

                continue;
            }

            $items = [...$items, ...$resource->getNavigationItems($this)];
        }

        $items = array_map($this->cloneNavigationItem(...), [...$items, ...$this->getNavigationItems()]);
        $everyItem = [...$items, ...array_map($this->cloneNavigationItem(...), $withheld)];
        $items = array_values(array_filter($items, static fn(NavigationItem $item): bool => $item->isVisible()));
        usort($items, static fn(NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

        $buckets = [];

        foreach ($items as $item) {
            $bucketKey = $this->getNavigationBucketKey($item);

            $buckets[$bucketKey] ??= ['group' => $bucketKey === '' ? null : $item->getGroup(), 'items' => []];
            $buckets[$bucketKey]['items'][] = $item;
        }

        $registeredGroups = [];

        foreach ($this->getNavigationGroups() as $key => $group) {
            $registeredGroups[] = ['key' => $key, 'group' => $group];
        }

        $enumOrder = [];
        $groups = [];

        foreach ($buckets as $bucketKey => $bucket) {
            $roots = NavigationItem::nestUnderParentItems($bucket['items']);
            $this->refuseOrphanedNavigationItems($bucket['items'], $roots, (string) $bucketKey, $everyItem);

            $bucketItems = array_values(array_filter(
                $roots,
                static fn(NavigationItem $item): bool => $item->getChildItems() !== [] || filled($item->getUrl()),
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

                if ($groupEnum instanceof UnitEnum) {
                    $group->labelAndIconFromEnum($groupEnum);
                }
            }

            $sort = match (true) {
                $position !== null => [1, $position, 0],
                $groupEnum instanceof UnitEnum => [2, $enumOrder[$groupEnum::class] ??= count($enumOrder), (int) array_search($groupEnum, $groupEnum::cases(), true)],
                default => [3, 0, 0],
            };

            $groups[] = [$sort, $group->items($bucketItems)];
        }

        usort($groups, static fn(array $a, array $b): int => $a[0] <=> $b[0]);

        return array_column($groups, 1);
    }

    /**
     * A panel built with `new` holds no resolver, so it offers a page on its static flag alone.
     *
     * @param class-string<Page> $page
     */
    private function canAccessNavigationPage(string $page): bool
    {
        return $this->pageResolver?->get($page)->canAccess() ?? true;
    }

    private function getNavigationBucketKey(NavigationItem $item): string
    {
        $group = $item->getGroup();

        return match (true) {
            $group instanceof UnitEnum => 'enum:' . $group::class . '::' . $group->name,
            blank($group) => '',
            default => 'string:' . $group,
        };
    }

    /**
     * A child its group's roots did not take in is dropped only when its parent is there but hidden; a parent in another group, or none at all, is a misconfiguration that Filament drops without a word.
     *
     * @param array<NavigationItem> $bucketItems the visible items of one group
     * @param array<NavigationItem> $roots       what nesting made of them
     * @param array<NavigationItem> $everyItem   every item of the panel, hidden ones and those of a page or resource that registers no navigation included
     */
    private function refuseOrphanedNavigationItems(array $bucketItems, array $roots, string $bucketKey, array $everyItem): void
    {
        $nested = [];

        foreach ($roots as $root) {
            foreach ($root->getChildItems() as $child) {
                $nested[spl_object_id($child)] = true;
            }
        }

        foreach ($bucketItems as $item) {
            $parentKey = $item->getParentItem();

            if ($parentKey === null || $parentKey === '' || isset($nested[spl_object_id($item)])) {
                continue;
            }

            $candidates = array_filter(
                $everyItem,
                static fn(NavigationItem $candidate): bool => $candidate !== $item && ($candidate->getKey() === $parentKey || (string) $candidate->getLabel() === $parentKey),
            );

            if (array_any($candidates, fn(NavigationItem $candidate): bool => $this->getNavigationBucketKey($candidate) === $bucketKey)) {
                continue;
            }

            $parent = array_first($candidates);

            if ($parent === null) {
                throw new LogicException(sprintf('The navigation entry [%s] names the parent [%s], which no entry of the panel has.', $item->getLabel(), $parentKey));
            }

            throw new LogicException(sprintf(
                'The navigation entry [%s] names the parent [%s], which sits in %s%s: a child and its parent must share a group.',
                $item->getLabel(),
                $parentKey,
                self::describeNavigationGroup($parent->getGroup()),
                blank($item->getGroup()) ? ', while the entry has no group' : sprintf(', not in the group [%s]', $item->getGroup() instanceof UnitEnum ? $item->getGroup()->name : $item->getGroup()),
            ));
        }
    }

    private static function describeNavigationGroup(string|UnitEnum|null $group): string
    {
        return blank($group) ? 'no group' : sprintf('the group [%s]', $group instanceof UnitEnum ? $group->name : $group);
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
