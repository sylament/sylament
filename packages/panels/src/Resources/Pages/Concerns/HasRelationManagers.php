<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages\Concerns;

use LogicException;
use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\RelationManagers\RelationManagerConfiguration;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\LiveComponent;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Metadata\UrlMapping;

/**
 * The page half of relation managers: the registrations a resource declares,
 * filtered to the ones this record shows, and the one component that mounts
 * them — a tab bar, a bare embed, a group's embeds, or nothing at all.
 */
trait HasRelationManagers
{
    /**
     * Bound statically because the trait is composed only by routed record
     * pages, so the key is this page's own and no second component on the URL
     * competes for it.
     */
    #[LiveProp(writable: true, url: new UrlMapping(as: 'relation'))]
    public ?string $activeRelationManager = null;

    /**
     * @var array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>|null
     */
    protected ?array $cachedRelationManagers = null;

    private ?RelationManagerResolver $relationManagerResolver = null;

    /**
     * @internal
     */
    #[Required]
    public function setRelationManagerResolver(RelationManagerResolver $relationManagerResolver): void
    {
        $this->relationManagerResolver = $relationManagerResolver;
    }

    /**
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    public function getCachedRelationManagers(): array
    {
        if (! $this->hasRecord()) {
            return [];
        }

        return $this->cachedRelationManagers ??= $this->getRelationManagers();
    }

    /**
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    public function getRelationManagers(): array
    {
        $managers = array_filter(
            $this->getAllRelationManagers(),
            function (string|RelationGroup|RelationManagerConfiguration $manager): bool {
                if ($manager instanceof RelationGroup) {
                    return $manager->ownerRecord($this->getRecord())->pageClass(static::class)->resolvedParentRecords($this->getResolvedParentRecords())->getManagers() !== [];
                }

                return $this->getRelationManagerResolver()->get($this->normalizeRelationManagerClass($manager))->canViewForRecord($this->getRecord(), static::class);
            },
        );

        $manager = array_find($managers, static fn(string|RelationGroup|RelationManagerConfiguration $manager): bool => ! $manager instanceof RelationGroup);

        if ($manager === null || $this->getRelationManagerResolver()->get($this->normalizeRelationManagerClass($manager))->canAccessOwnerRecord($this->getRecord(), static::class, $this->getResolvedParentRecords())) {
            return $managers;
        }

        return [];
    }

    /**
     * The single component the content schema holds. Filament's four arms minus
     * the combined content tab: many managers behind a tab bar, one group as a
     * plain container of its embeds, one manager as a bare embed, and none at
     * all as a hidden group — so the content schema is never empty and the page
     * template needs no branch of its own.
     */
    public function getRelationManagersContentComponent(): Component
    {
        $managers = $this->getCachedRelationManagers();

        $this->healActiveRelationManager($managers);

        if (count($managers) > 1) {
            $tabs = [];

            // The registration keys are carried through: `Tabs` re-keys its tabs
            // from them and compares the active manager against them, so
            // re-indexing here would break switching with no error anywhere.
            foreach ($managers as $tabKey => $manager) {
                $tabs[$tabKey] = $manager instanceof RelationGroup
                    ? $this->makeRelationGroupTab($manager, (string) $tabKey)
                    : $this->makeRelationManagerTab($manager, (string) $tabKey);
            }

            return Tabs::make()
                ->key('relationManagerTabs')
                ->liveComponentProperty('activeRelationManager')
                ->contained(false)
                ->tabs($tabs);
        }

        $firstKey = array_key_first($managers);

        if ($firstKey === null) {
            return Group::make()->hidden();
        }

        $manager = $managers[$firstKey];

        if ($manager instanceof RelationGroup) {
            $manager->ownerRecord($this->getRecord())->pageClass(static::class)->resolvedParentRecords($this->getResolvedParentRecords());

            return Group::make($this->makeRelationGroupEmbeds($manager));
        }

        return $this->makeRelationManagerEmbed($manager, $this->normalizeRelationManagerClass($manager));
    }

    /**
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    protected function getAllRelationManagers(): array
    {
        return $this->getResourceInstance()->getRelations();
    }

    /**
     * @param class-string<RelationManager>|RelationManagerConfiguration $manager
     *
     * @return class-string<RelationManager>
     */
    protected function normalizeRelationManagerClass(string|RelationManagerConfiguration $manager): string
    {
        return $manager instanceof RelationManagerConfiguration ? $manager->relationManager : $manager;
    }

    /**
     * @internal the locator the tabs ask a manager's gate through
     */
    protected function getRelationManagerResolver(): RelationManagerResolver
    {
        return $this->relationManagerResolver
            ?? throw new LogicException(sprintf('The page [%s] was built outside the container, so it holds no relation manager resolver; register it as an autowired service.', static::class));
    }

    /**
     * Filament runs this from a `rendering` hook, which UX has no counterpart
     * for; folding it into the builder keeps the self-healing — an active
     * manager the registrations no longer name falls back to the first on every
     * render — and the string cast is what keeps an integer registration key
     * out of a `?string` property.
     *
     * @param array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration> $managers
     */
    private function healActiveRelationManager(array $managers): void
    {
        if (array_key_exists($this->activeRelationManager ?? '', $managers)) {
            return;
        }

        $firstKey = array_key_first($managers);

        $this->activeRelationManager = $firstKey === null ? null : (string) $firstKey;
    }

    /**
     * @param class-string<RelationManager>|RelationManagerConfiguration $manager
     */
    private function makeRelationManagerTab(string|RelationManagerConfiguration $manager, string $tabKey): Tab
    {
        $class = $this->normalizeRelationManagerClass($manager);

        return $class::getTabComponent($this->getRecord(), static::class)
            ->components(fn(): array => [$this->makeRelationManagerEmbed($manager, $class, $class . '-' . $tabKey)]);
    }

    private function makeRelationGroupTab(RelationGroup $group, string $tabKey): Tab
    {
        $group->ownerRecord($this->getRecord())->pageClass(static::class)->resolvedParentRecords($this->getResolvedParentRecords());

        return $group->getTabComponent()
            ->components(fn(): array => $this->makeRelationGroupEmbeds($group, $tabKey));
    }

    /**
     * The group arrives with its owner, page and the page's ancestors already
     * on it — both arms set them before they ask it for anything, as Filament's
     * set the first two. The tab key is null for the lone group, which sits in
     * no tab.
     *
     * @return list<LiveComponent>
     */
    private function makeRelationGroupEmbeds(RelationGroup $group, ?string $tabKey = null): array
    {
        $embeds = [];

        foreach ($group->getManagers() as $groupKey => $manager) {
            $class = $this->normalizeRelationManagerClass($manager);

            // The tab key and the in-group key join the class, so one manager held twice keeps one identity per place.
            $embeds[] = $this->makeRelationManagerEmbed($manager, $class, $tabKey === null ? $class . '-' . $groupKey : $class . '-' . $tabKey . '-' . $groupKey);
        }

        return $embeds;
    }

    /**
     * The owner rides the embed as its route key rather than the record itself,
     * because that is what the manager's own wire property holds, and the
     * page's parent keys ride beside it, so the manager resolves its owner
     * within the chain the page resolves its own record within.
     *
     * @param class-string<RelationManager>|RelationManagerConfiguration $manager
     * @param class-string<RelationManager> $class
     */
    private function makeRelationManagerEmbed(string|RelationManagerConfiguration $manager, string $class, ?string $key = null): LiveComponent
    {
        return LiveComponent::make($class, [
            'ownerRecord' => $this->getRecordKey(),
            'pageClass' => static::class,
            'parentRecords' => $this->parentRecords,
            ...$class::getDefaultProperties(),
            ...($manager instanceof RelationManagerConfiguration ? $manager->getProperties() : []),
        ])->key($key ?? $class);
    }
}
