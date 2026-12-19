<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Navigation\MessageShelf;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Sylament\Tests\Fixtures\Panels\Navigation\ShelfGroup;
use Sylament\Tests\Fixtures\Panels\Pages\SluggedSettingsPage;
use Sylament\Tests\Fixtures\Panels\Pages\UnlistedFaultyPage;
use Sylament\Tests\Fixtures\Panels\Resources\ArbourResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\PottingShedResource;
use Sylament\Tests\Fixtures\Panels\Resources\UnlistedArticleResource;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it("draws the panel's pages, resources and items sorted as one list, bucketed into the groups registered by key or label, then the unregistered ones", function (): void {
    $page = $this->visit('/panel-branded');
    $labels = fn(string $scope): array => $page->filter($scope . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn($label): string => $label->text());

    expect($labels(Selectors::NAVIGATION))->toBe(['Pinned', 'Overview', 'Articles', 'Year End Report Page', 'Quarterly', 'Catalogue', 'Glossary'])
        ->and($page->filter(Selectors::NAVIGATION . ' [data-group-label]')->each(fn($group): ?string => $group->attr('data-group-label')))->toBe(['Reports', 'Library', 'Misc'])
        ->and($labels(Selectors::navigationGroup('Library')))->toBe(['Catalogue']);
});

it('assembles the same navigation on every call, leaving the registered groups as they were', function (): void {
    $panel = $this::getContainer()->get(PanelRegistry::class)->get('panel-branded');
    $labels = static fn(array $groups): array => array_map(
        static fn(NavigationGroup $group): array => [$group->getLabel(), array_map(static fn(NavigationItem $item): string => $item->getLabel(), $group->getItems())],
        $groups,
    );

    $first = $labels($panel?->getNavigation() ?? []);

    expect($labels($panel?->getNavigation() ?? []))->toBe($first)
        ->and($first[2])->toBe(['Library', ['Catalogue']])
        ->and($panel?->getNavigationGroups()['library']->getItems())->toBe([]);
});

it('refuses resource navigation on a panel built with new, which assembles the rest', function (): void {
    $pages = new Panel()->id('shell')->pages([SluggedSettingsPage::class]);
    $resources = new Panel()->id('panel-new')->resources([ArticleResource::class]);

    expect(array_map(static fn(NavigationItem $item): string => $item->getLabel(), $pages->getNavigation()[0]->getItems()))->toBe(['Slugged Settings Page'])
        ->and(fn(): array => $resources->getNavigation())->toThrow(LogicException::class, 'Resource navigation needs the container-built panel — build panels through a PanelProvider.');
});

it('leaves out a page whose instance refuses access', function (): void {
    $labels = function (User $user): array {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($user);

        return $this->visit('/gate-instances/front-desk', client: $client)->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());
    };

    expect($labels(new User('bob@example.com')))->toBe(['Front desk'])
        ->and($labels(new User('ada@example.com', ['ROLE_ADMIN'])))->toBe(['Front desk', 'Staff room']);
});

it('leaves out a resource whose voters refuse viewAny', function (): void {
    $labels = function (User $user): array {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($user);

        return $this->visit('/navigation-desk/listed-atlases', client: $client)->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());
    };

    expect($labels(new User('bob')))->toBe(['Atlases'])
        ->and($labels(new User('ada', ['ROLE_EDITOR'])))->toBe(['Dossiers', 'Atlases']);
});

it('places a registered group given as a message by its translated label, ahead of an unregistered one sorted before it', function (): void {
    $page = $this->visit('/translated/translated-desk-page');

    expect($page->filter(Selectors::NAVIGATION . ' [data-group-label]')->each(fn($group): ?string => $group->attr('data-group-label')))->toBe(['Library (translated)', 'Misc']);
});

it('answers a registered group given as a message by its translation, and a NavigationGroup as registered', function (): void {
    $library = NavigationGroup::make('Library');

    expect($this::getContainer()->get(PanelRegistry::class)->get('translated')?->getNavigationGroups())->toBe(['Library (translated)'])
        ->and(Panel::make()->id('panel-grouped')->navigationGroups(['library' => $library])->getNavigationGroups()['library'])->toBe($library);
});

it('refuses a registered group that holds items of its own, since the panel fills a registered group with the entries naming it', function (): void {
    $library = NavigationGroup::make('Library')->items([NavigationItem::make('Catalogue')->url('/catalogue')]);

    expect(fn(): Panel => Panel::make()->id('panel-registered-items')->navigationGroups(['Reports', 'library' => $library]))
        ->toThrow(LogicException::class, 'The navigation group [Library] registered through navigationGroups() holds items(): a registered group takes its entries from the panel, so give each entry group() or build the navigation with navigation().');
});

describe('enum groups', function (): void {
    it('registers an enum class as one group per case, labeled, iconed and collapsed as each case says, in case order, and refuses a class that is no enum', function (): void {
        $navigation = Panel::make()->id('panel-enum')->navigationGroups(ShelfGroup::class)->navigationItems([
            NavigationItem::make('Atlas')->group(ShelfGroup::Maps)->sort(-1)->url('/atlas'),
            NavigationItem::make('Almanac')->group(ShelfGroup::Books)->url('/almanac'),
        ])->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): array => [(string) $group->getLabel(), $group->getIcon(), $group->isCollapsible(), $group->isCollapsed()], $navigation))
            ->toBe([['Books (translated)', 'support:star', false, false], ['<em>Maps</em>', null, true, true]])
            ->and(fn(): Panel => Panel::make()->id('panel-enum')->navigationGroups('Shelves'))
            ->toThrow(LogicException::class, 'Enum class [Shelves] does not exist for navigation groups.');
    });

    it('orders the groups ungrouped first, then the registered ones as registered, then unregistered enum cases in case order, a case that is a message among them, then the remaining names, an unregistered case taking its label and icon but not its collapsed state', function (): void {
        $navigation = Panel::make()->id('panel-ordered')
            ->navigationGroups(['Reports', 'Maps' => NavigationGroup::make('Registered maps')])
            ->navigationItems([
                NavigationItem::make('Zines')->group('Zeta')->sort(-9)->url('/zines'),
                NavigationItem::make('Sonnets')->group(PlainShelf::Poems)->sort(-8)->url('/sonnets'),
                NavigationItem::make('Almanac')->group(ShelfGroup::Books)->sort(-7)->url('/almanac'),
                NavigationItem::make('Sagas')->group(PlainShelf::Novels)->sort(-6)->url('/sagas'),
                NavigationItem::make('Atlas')->group(ShelfGroup::Maps)->sort(-5)->url('/atlas'),
                NavigationItem::make('Gazette')->group(MessageShelf::Periodicals)->sort(-4)->url('/gazette'),
                NavigationItem::make('Quarterly')->group('Reports')->url('/quarterly'),
                NavigationItem::make('Pinned')->url('/pinned'),
            ])
            ->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): ?string => $group->getLabel() === null ? null : (string) $group->getLabel(), $navigation))
            ->toBe([null, 'Reports', 'Registered maps', 'Novels', 'Poems', 'Books (translated)', 'Periodicals (translated)', 'Zeta'])
            ->and([$navigation[5]->getIcon(), $navigation[5]->isCollapsible()])->toBe(['support:star', true]);
    });

    it('keeps a name and an enum case of that name apart, each group with its own items', function (): void {
        $navigation = Panel::make()->id('panel-collided')->navigationGroups(PlainShelf::class)->navigationItems([
            NavigationItem::make('Sagas')->group(PlainShelf::Novels)->url('/sagas'),
            NavigationItem::make('Thrillers')->group('Novels')->url('/thrillers'),
        ])->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): array => [$group->getLabel(), array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems())], $navigation))
            ->toBe([['Novels', ['Sagas']], ['Novels', ['Thrillers']]]);
    });
});

describe('nesting', function (): void {
    it('folds an item under the parent its group holds by key or label, in sort order, and drops a linkless item with no children', function (): void {
        $navigation = Panel::make()->id('panel-nested')->navigationItems([
            NavigationItem::make('Shelves')->key('shelves')->icon('support:star')->url('/shelves'),
            NavigationItem::make('Novels')->parentItem('shelves')->sort(2)->url('/novels'),
            NavigationItem::make('Poems')->parentItem('Shelves')->sort(1)->url('/poems'),
            NavigationItem::make('Reading room')->icon('support:star'),
            NavigationItem::make('Carrels')->parentItem('Reading room')->url('/carrels'),
            NavigationItem::make('Placeholder'),
        ])->getNavigation();

        $tree = static fn(NavigationItem $item): array => [(string) $item->getLabel(), array_map(static fn(NavigationItem $child): string => (string) $child->getLabel(), $item->getChildItems())];

        expect(array_map(static fn(NavigationGroup $group): array => array_map($tree, $group->getItems()), $navigation))
            ->toBe([[['Shelves', ['Poems', 'Novels']], ['Reading room', ['Carrels']]]]);
    });

    it('refuses an entry whose parent sits in another group or matches no entry, and drops one whose parent is hidden', function (): void {
        $panel = static fn(NavigationItem ...$items): Panel => Panel::make()->id('panel-orphans')->navigationItems([
            NavigationItem::make('Shelves')->key('shelves')->icon('support:star')->url('/shelves')->group('Library'),
            NavigationItem::make('Vault')->icon('support:star')->url('/vault')->hidden()->group('Library'),
            ...$items,
        ]);

        expect(fn(): array => $panel(NavigationItem::make('Novels')->parentItem('shelves')->group('Reading')->url('/novels'))->getNavigation())
            ->toThrow(LogicException::class, 'The navigation entry [Novels] names the parent [shelves], which sits in the group [Library], not in the group [Reading]: a child and its parent must share a group.')
            ->and(fn(): array => $panel(NavigationItem::make('Maps')->parentItem('Shelves')->url('/maps'))->getNavigation())
            ->toThrow(LogicException::class, 'The navigation entry [Maps] names the parent [Shelves], which sits in the group [Library], while the entry has no group: a child and its parent must share a group.')
            ->and(fn(): array => $panel(NavigationItem::make('Stray')->parentItem('Cellar')->group('Library')->url('/stray'))->getNavigation())
            ->toThrow(LogicException::class, 'The navigation entry [Stray] names the parent [Cellar], which no entry of the panel has.')
            ->and(array_map(static fn(NavigationGroup $group): array => array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems()), $panel(NavigationItem::make('Vaulted')->parentItem('Vault')->group('Library')->url('/vaulted'))->getNavigation()))
            ->toBe([['Shelves']])
            ->and(array_map(static fn(NavigationGroup $group): array => array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems()), $panel(NavigationItem::make('Hidden novels')->parentItem('shelves')->group('Reading')->url('/novels')->hidden())->getNavigation()))
            ->toBe([['Shelves']]);
    });

    it('drops an entry whose parent is a page that registers no navigation, as it does one whose parent is hidden, so what throws never depends on who is signed in', function (): void {
        $navigation = Panel::make()->id('panel-withheld')->pages([UnlistedFaultyPage::class])->navigationItems([
            NavigationItem::make('Reports')->icon('support:star')->url('/reports'),
            NavigationItem::make('Faulty sub')->parentItem(UnlistedFaultyPage::class)->url('/faulty-sub'),
        ])->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): array => array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems()), $navigation))
            ->toBe([['Reports']]);
    });

    it("keeps a refused parent's child to its own gate", function (): void {
        $children = function (User $user): array {
            $client = $this::getContainer()->get('test.client');
            $client->loginUser($user);

            return $this->visit('/gate-instances/staff-locker', client: $client)->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_CHILD_ITEMS . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());
        };

        expect($children(new User('bob@example.com')))->toBe([])
            ->and($children(new User('ada@example.com', ['ROLE_ADMIN'])))->toBe(['Staff locker']);
    });

    it("keeps a refused resource's child item to its own gate", function (): void {
        $labels = function (User $user, string $uri, string $scope): array {
            $client = $this::getContainer()->get('test.client');
            $client->loginUser($user);

            return $this->visit($uri, client: $client)->filter($scope . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());
        };

        expect($labels(new User('bob'), '/navigation-desk/listed-atlases', Selectors::NAVIGATION))->toBe(['Atlases'])
            ->and($labels(new User('ada', ['ROLE_EDITOR']), '/navigation-desk/iconed-dossiers', Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_CHILD_ITEMS))->toBe(['Dossier shelf']);
    });

    it('drops an entry whose parent is a resource that registers no navigation, building no badge for it', function (): void {
        $navigation = Panel::make()->id('panel-withheld-resource')->resources([UnlistedArticleResource::class])->navigationItems([
            NavigationItem::make('Reports')->icon('support:star')->url('/reports'),
            NavigationItem::make('Unlisted sub')->parentItem(UnlistedArticleResource::class)->url('/unlisted-sub'),
        ])->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): array => array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems()), $navigation))
            ->toBe([['Reports']]);
    });

    it('keys the entry of a decorated resource by the class the panel registers, so an entry naming that class nests under it, or drops when it registers no navigation', function (): void {
        $this::bootKernel(['environment' => 'decorated_components']);
        $navigation = Panel::make()->id('panel-decorated-resources')->resources([ArbourResource::class, PottingShedResource::class])->navigationItems([
            NavigationItem::make('Trellis')->parentItem(ArbourResource::class)->url('/trellis'),
            NavigationItem::make('Potting bench')->parentItem(PottingShedResource::class)->url('/potting-bench'),
        ])->getNavigation();

        expect(array_map(static fn(NavigationItem $item): array => [(string) $item->getLabel(), array_map(static fn(NavigationItem $child): string => (string) $child->getLabel(), $item->getChildItems())], $navigation[0]->getItems()))
            ->toBe([['Gardens', ['Trellis']]]);
    });

    it('lets a page on two panels name its parent on the one that draws it, by overriding getNavigationItems() for the panel it is asked by', function (): void {
        $registry = $this::getContainer()->get(PanelRegistry::class);
        $tree = static fn(string $id): array => array_map(static fn(NavigationItem $item): array => [(string) $item->getLabel(), array_map(static fn(NavigationItem $child): string => (string) $child->getLabel(), $item->getChildItems())], $registry->get($id)?->getNavigation()[0]->getItems() ?? []);

        expect($tree('annex-desk'))->toBe([['Loan desk', ['Annex Desk Page']]])
            ->and($tree('annex-only'))->toBe([['Annex Desk Page', []]]);
    });

    it('settles each child afresh on every assembly, so an item the panel holds answers for the request asking', function (): void {
        $asked = 0;
        $panel = Panel::make()->id('panel-nested')->navigationItems([
            NavigationItem::make('Shelves')->icon('support:star')->url('/shelves')->childItems([
                NavigationItem::make('Novels')->url('/novels')->activeWhen(function () use (&$asked): bool {
                    return ++$asked === 1;
                }),
            ]),
        ]);

        $active = static fn(): bool => $panel->getNavigation()[0]->getItems()[0]->hasActiveChildItems();

        expect([$active(), $active(), $asked])->toBe([true, false, 2]);
    });
});

describe('builder', function (): void {
    it('replaces the derived navigation with the one its closure builds, unsorted, its hidden items and emptied groups dropped, its loose items first, every group collapsing as the panel says', function (): void {
        $calls = 0;
        $panel = Panel::make()->id('shell')->collapsibleNavigationGroups(false)->pages([SluggedSettingsPage::class])
            ->navigation(function (NavigationBuilder $builder, Panel $panel) use (&$calls): NavigationBuilder {
                $calls++;

                return $builder
                    ->group('Archive', [NavigationItem::make('Old')->sort(2)->url('/old'), NavigationItem::make('Older')->sort(1)->url('/older')])
                    ->group(NavigationGroup::make('Trash')->items([NavigationItem::make('Gone')->hidden()->url('/gone')]))
                    ->items([NavigationItem::make($panel->getId() ?? '')->url('/home'), NavigationItem::make('Secret')->visible(false)->url('/secret')]);
            });

        $navigation = $panel->getNavigation();

        expect(array_map(static fn(NavigationGroup $group): array => [$group->getLabel(), $group->isCollapsible(), array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $group->getItems())], $navigation))
            ->toBe([[null, false, ['shell']], ['Archive', false, ['Old', 'Older']]])
            ->and($calls)->toBe(1)
            ->and([$panel->hasNavigation(), $panel->hasNavigationBuilder()])->toBe([true, true]);
    });

    it('leaves a custom navigation builder unfiltered, offering the item of a resource its user may not list', function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser(new User('bob'));

        $labels = $this->visit('/navigation-builder-desk/listed-atlases', client: $client)->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());

        expect($labels)->toBe(['Dossier ledger']);
    });

    it('keeps an item of a group built outside the closure on the second call when it was hidden on the first', function (): void {
        $hidden = true;
        $group = NavigationGroup::make('Archive')->items([
            NavigationItem::make('Old')->url('/old'),
            NavigationItem::make('Sealed')->visible(static function () use (&$hidden): bool {
                return !$hidden;
            })->url('/sealed'),
        ]);
        $panel = Panel::make()->id('shell')->navigation(static fn(NavigationBuilder $builder): NavigationBuilder => $builder->group($group));
        $labels = static fn(array $navigation): array => array_map(static fn(NavigationItem $item): string => (string) $item->getLabel(), $navigation[0]->getItems());

        $first = $labels($panel->getNavigation());
        $hidden = false;

        expect($first)->toBe(['Old'])
            ->and($labels($panel->getNavigation()))->toBe(['Old', 'Sealed']);
    });

    it('turns the navigation off for a closure answering false, and keeps the derived one for a closure answering true', function (): void {
        $derived = Panel::make()->id('shell')->pages([SluggedSettingsPage::class])->navigation(fn(): bool => true);

        expect(Panel::make()->id('shell')->navigation(fn(): bool => false)->hasNavigation())->toBeFalse()
            ->and([$derived->hasNavigation(), $derived->hasNavigationBuilder(), (string) $derived->getNavigation()[0]->getItems()[0]->getLabel()])->toBe([true, false, 'Slugged Settings Page']);
    });

    it('draws no sidebar, no drawer toggle and no sidebar controller for a panel with its navigation off', function (): void {
        $shell = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => Panel::make()->id('panel-navless')->navigation(false)->sidebarCollapsibleOnDesktop()])->crawler();

        expect($shell->filter(Selectors::SIDEBAR . ', ' . Selectors::TOPBAR . ' button[aria-controls="' . Selectors::SIDEBAR_ID . '"], [data-controller~="sylament--panels--sidebar"]')->count())->toBe(0)
            ->and($shell->filter(Selectors::TOPBAR . ' ' . Selectors::USER_MENU_TRIGGER)->count())->toBe(1);
    });
});
