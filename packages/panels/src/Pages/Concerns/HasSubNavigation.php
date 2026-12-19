<?php

declare(strict_types=1);

namespace Sylament\Panels\Pages\Concerns;

use LogicException;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Enums\SubNavigationPosition;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Service\Attribute\Required;
use UnitEnum;

use function Sylament\Support\filled;

trait HasSubNavigation
{
    protected static ?SubNavigationPosition $subNavigationPosition = null;

    /**
     * @var array<NavigationGroup>
     */
    protected array $cachedSubNavigation;

    private ?CurrentPanel $currentPanel = null;

    private ?PanelRegistry $panels = null;

    private ?UrlGeneratorInterface $subNavigationUrlGenerator = null;

    private ?PageResolver $subNavigationPageResolver = null;

    #[Required]
    public function setSubNavigationServices(CurrentPanel $currentPanel, PanelRegistry $panels, UrlGeneratorInterface $urlGenerator): void
    {
        $this->currentPanel = $currentPanel;
        $this->panels = $panels;
        $this->subNavigationUrlGenerator = $urlGenerator;
    }

    /**
     * @internal
     */
    #[Required]
    public function setSubNavigationPageResolver(PageResolver $pageResolver): void
    {
        $this->subNavigationPageResolver = $pageResolver;
    }

    /**
     * @return array<NavigationItem|NavigationGroup>
     */
    public function getSubNavigation(): array
    {
        return [];
    }

    /**
     * The band's own navigation, normalized to groups: every ungrouped item in one
     * label-less group first — a declared group carrying no label of its own folds
     * its items in there rather than drawing a second one — then a group per label.
     * Memoized for the render.
     *
     * @return array<NavigationGroup>
     */
    public function getCachedSubNavigation(): array
    {
        if (isset($this->cachedSubNavigation)) {
            return $this->cachedSubNavigation;
        }

        $items = [];
        $groups = [];
        $ungroupedItems = [];

        foreach ($this->getSubNavigation() as $entry) {
            if ($entry instanceof NavigationGroup) {
                $label = $entry->getLabel();

                if (filled($label)) {
                    $groups[(string) $label] = $entry;

                    continue;
                }

                $ungroupedItems = [...$ungroupedItems, ...$entry->getItems()];

                continue;
            }

            $items[] = $entry;
        }

        foreach ($this->sortVisibleNavigationItems($items) as $item) {
            $group = $item->getGroup();

            if (! filled($group)) {
                $ungroupedItems[] = $item;

                continue;
            }

            $groupKey = $group instanceof UnitEnum ? $group->name : $group;

            $groups[$groupKey] ??= $group instanceof UnitEnum ? NavigationGroup::fromEnum($group) : NavigationGroup::make()->label($group);
            $groups[$groupKey]->items([...$groups[$groupKey]->getItems(), $item]);
        }

        foreach ($groups as $group) {
            $group
                ->items($this->processParentNavigationItems($this->sortVisibleNavigationItems($group->getItems())))
                ->collapsible(false);
        }

        $ungroupedItems = $this->processParentNavigationItems($this->sortVisibleNavigationItems($ungroupedItems));

        return $this->cachedSubNavigation = [
            ...($ungroupedItems === [] ? [] : [NavigationGroup::make()->items($ungroupedItems)->collapsible(false)]),
            ...array_values($groups),
        ];
    }

    /**
     * @param array<NavigationItem> $items
     *
     * @return array<NavigationItem>
     */
    protected function processParentNavigationItems(array $items): array
    {
        return NavigationItem::nestUnderParentItems($items);
    }

    /**
     * The page static wins over the panel knob, which wins over `Start` — and a page
     * built outside the container, holding neither service, answers `Start`.
     */
    public function getSubNavigationPosition(): SubNavigationPosition
    {
        return static::$subNavigationPosition
            ?? $this->getSubNavigationPanel()?->getSubNavigationPosition()
            ?? SubNavigationPosition::Start;
    }

    /**
     * @param array<class-string<Page>> $components
     *
     * @return array<NavigationItem>
     */
    public function generateNavigationItems(array $components): array
    {
        $parameters = $this->getSubNavigationParameters();

        $items = [];

        foreach ($components as $component) {
            if (! $component::shouldRegisterNavigation() || ! $this->canAccessSubNavigationPage($component, $parameters)) {
                continue;
            }

            if (is_subclass_of($component, ResourcePage::class)) {
                $items = [...$items, ...$this->generateResourcePageNavigationItems($component, $parameters)];

                continue;
            }

            $items[] = NavigationItem::make($component::getNavigationLabel())
                ->key($component)
                ->group($component::getNavigationGroup())
                ->parentItem($component::getNavigationParentItem())
                ->icon($component::getNavigationIcon())
                ->sort($component::getNavigationSort())
                ->badge($component::getNavigationBadge(), color: $component::getNavigationBadgeColor())
                ->badgeTooltip($component::getNavigationBadgeTooltip())
                ->url($this->generatePageNavigationUrl($component))
                ->activeWhen(fn(): bool => $component === $this->getRegisteredClass());
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSubNavigationParameters(): array
    {
        return [];
    }

    /**
     * @param class-string<Page>   $pageClass
     * @param array<string, mixed> $parameters
     *
     * @return array<NavigationItem>
     */
    protected function generateResourcePageNavigationItems(string $pageClass, array $parameters): array
    {
        throw new LogicException(sprintf(
            'The page [%s] lists the resource page [%s] in its sub-navigation, but resource sub-navigation lands with the record pages.',
            static::class,
            $pageClass,
        ));
    }

    /**
     * A resource page's gate takes the parameters with the mounted record page's own record in place of its key where
     * they name that key, which the URLs keep, and any other `record` as the parameters answer it; a page built with
     * `new` holds no resolver, so it lists a page on its static flag alone.
     *
     * @param class-string<Page>   $component
     * @param array<string, mixed> $parameters
     */
    private function canAccessSubNavigationPage(string $component, array $parameters): bool
    {
        $page = $this->subNavigationPageResolver?->get($component);

        if ($page === null) {
            return true;
        }

        if (! $page instanceof ResourcePage) {
            return $page->canAccess();
        }

        $key = $parameters['record'] ?? null;
        $isOwnRecordKey = (is_string($key) || is_int($key)) && method_exists($this, 'getRecordKey') && (string) $key === $this->getRecordKey();

        if ($isOwnRecordKey && method_exists($this, 'hasRecord') && method_exists($this, 'getRecord') && $this->hasRecord() === true) {
            $parameters['record'] = $this->getRecord();
        }

        return $page->canAccess($parameters);
    }

    /**
     * @param array<NavigationItem> $items
     *
     * @return array<NavigationItem>
     */
    private function sortVisibleNavigationItems(array $items): array
    {
        $items = array_values(array_filter($items, static fn(NavigationItem $item): bool => $item->isVisible()));

        usort($items, static fn(NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

        return $items;
    }

    /**
     * @param class-string<Page> $component
     */
    private function generatePageNavigationUrl(string $component): string
    {
        $panel = $this->getSubNavigationPanel()
            ?? throw new LogicException(sprintf('The page [%s] builds sub-navigation outside any panel, so the route of [%s] cannot be generated.', static::class, $component));

        $urlGenerator = $this->subNavigationUrlGenerator
            ?? throw new LogicException(sprintf('The page [%s] was built outside the container, so it holds no URL generator; register it as an autowired service.', static::class));

        return $urlGenerator->generate($component::getRouteName($panel));
    }

    private function getSubNavigationPanel(): ?Panel
    {
        return $this->currentPanel?->get() ?? $this->panels?->getDefault();
    }
}
