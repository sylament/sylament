<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Pages\BootedTextPage;
use Sylament\Tests\Fixtures\Panels\Pages\CardIndexPage;
use Sylament\Tests\Fixtures\Panels\Pages\GreetingPage;
use Sylament\Tests\Fixtures\Panels\Pages\LoanDeskPage;
use Sylament\Tests\Fixtures\Panels\Pages\MonthlyReportPage;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Pages\OrphanPage;
use Sylament\Tests\Fixtures\Panels\Pages\ReadingRoomPage;
use Sylament\Tests\Fixtures\Panels\Pages\SettingsFirstPage;
use Sylament\Tests\Fixtures\Panels\Pages\SettingsPage;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListModalArticles;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

afterEach(function (): void {
    LoanDeskPage::navigationLabel('Loan desk');
    LoanDeskPage::navigationIcon('support:star');
    CardIndexPage::navigationParentItem(LoanDeskPage::class);
    CardIndexPage::navigationSort(3);
    Page::navigationGroup(null);
});

describe('title and heading', function (): void {
    it('titles the document and heads the page with its humanized class name', function (): void {
        $page = $this->visit('/pages/notes-page');

        expect($page->filter(Selectors::DOCUMENT_TITLE)->text())->toBe('Notes Page')
            ->and($page->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page')
            ->and($page->filter('p.sy-pa-header-subheading'))->toHaveCount(0);
    });

    it('replaces both with a title, and only the heading with a heading of its own, under which a subheading reads', function (): void {
        $report = $this->visit('/pages/reports/monthly');
        $settings = $this->visit('/pages/settings-page');

        expect($report->filter(Selectors::DOCUMENT_TITLE)->text())->toBe('Monthly report')
            ->and($report->filter(Selectors::PAGE_HEADING)->text())->toBe('Monthly report')
            ->and($settings->filter(Selectors::DOCUMENT_TITLE)->text())->toBe('Site settings')
            ->and($settings->filter(Selectors::PAGE_HEADING)->text())->toBe('Configure the site')
            ->and($settings->filter('p.sy-pa-header-subheading')->text())->toBe('Changes apply to every visitor.');
    });
});

describe('breadcrumbs', function (): void {
    it('translates a breadcrumb message, a linked crumb and a plain one', function (): void {
        $page = $this->visit('/translated/translated-desk-page');

        expect($page->filter(SupportSelectors::LINKED_BREADCRUMB)->each(fn(Crawler $crumb): array => [$crumb->text(), $crumb->attr('href')]))->toBe([['Home (translated)', '/translated/translated-desk-page']])
            ->and($page->filter(SupportSelectors::UNLINKED_BREADCRUMB)->each(fn(Crawler $crumb): string => $crumb->text()))->toBe(['Desk here (translated)']);
    });

    it('renders no trail by default, and the crumbs a page returns, a string key as a link', function (): void {
        $notes = $this->visit('/pages/notes-page');
        $settings = $this->visit('/pages/settings-page');

        expect($notes->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page')
            ->and($notes->filter(SupportSelectors::BREADCRUMBS))->toHaveCount(0)
            ->and($notes->filter(Selectors::HEADER_WITH_BREADCRUMBS))->toHaveCount(0)
            ->and($settings->filter(SupportSelectors::LINKED_BREADCRUMB)->each(fn(Crawler $crumb): array => [$crumb->text(), $crumb->attr('href')]))->toBe([['Pages', '/pages/notes-page']])
            ->and($settings->filter(SupportSelectors::UNLINKED_BREADCRUMB)->each(fn(Crawler $crumb): string => $crumb->text()))->toBe(['Settings'])
            ->and($settings->filter(Selectors::HEADER_WITH_BREADCRUMBS))->toHaveCount(1);
    });
});

describe('navigation', function (): void {
    it('labels the navigation from a static getter returning a message', function (): void {
        $page = $this->visit('/translated/translated-desk-page');
        $item = $page->filter(Selectors::navigationGroup('Library (translated)'));

        expect($item->filter(Selectors::NAVIGATION_ITEM_LABEL)->text())->toBe('Desk (translated)')
            ->and($item->filter(SupportSelectors::BADGE)->text())->toBe('New (translated)');
    });

    it('shows a page on its sidebar item by its label, icon, sort and badge', function (): void {
        $notes = $this->visit('/pages/notes-page');
        $settings = $this->visit('/pages/settings-page');
        $report = $this->visit('/pages/reports/monthly');

        $item = fn(Crawler $page, string $href): Crawler => $page->filter(Selectors::NAVIGATION . " a[href=\"{$href}\"]");
        $ungrouped = $notes->filter(Selectors::NAVIGATION . ' ' . Selectors::UNGROUPED_NAVIGATION_GROUP . ' ' . Selectors::NAVIGATION_ITEM_LABEL);

        expect($ungrouped->each(fn(Crawler $label): string => $label->text()))->toBe(['Notes Page', 'Reports', 'Templated Page'])
            ->and($item($notes, '/pages/settings-page')->filter(Selectors::NAVIGATION_ITEM_LABEL)->text())->toBe('Site settings')
            ->and($item($notes, '/pages/settings-page')->filter('svg')->text())->toBe('home')
            ->and($item($settings, '/pages/settings-page')->filter('svg')->text())->toBe('rectangle-stack')
            ->and($item($report, '/pages/reports/monthly')->filter('svg')->text())->toBe('home')
            ->and($item($notes, '/pages/notes-page')->filter('svg'))->toHaveCount(0)
            ->and($item($notes, '/pages/settings-page')->filter(SupportSelectors::BADGE . SupportSelectors::color('danger'))->text())->toBe('3')
            ->and($item($notes, '/pages/notes-page')->filter(SupportSelectors::BADGE))->toHaveCount(0);
    });

    it('puts a page naming a navigation group under that group, and one naming none among the ungrouped', function (): void {
        $page = $this->visit('/pages/notes-page');

        expect($page->filter(Selectors::navigationGroup('Configuration') . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toBe(['Site settings'])
            ->and($page->filter(Selectors::NAVIGATION . ' ' . Selectors::UNGROUPED_NAVIGATION_GROUP . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toContain('Notes Page')->not->toContain('Site settings');
    });

    it('leaves a page that opts out of navigation off the sidebar and a sub-navigation band, while its route still answers', function (): void {
        $settings = $this->visit('/pages/settings-page');
        $labels = fn(string $scope): array => $settings->filter($scope . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());

        expect($labels(Selectors::NAVIGATION))->toContain('Notes Page', 'Site settings')->not->toContain('Standalone Page')
            ->and($labels(Selectors::SUB_NAVIGATION))->toBe(['Notes Page'])
            ->and($this->visit('/pages/standalone-page')->filter(Selectors::PAGE))->toHaveCount(1);
    });

    it('nests a page under the page its parent-item static names, in the enum group it names, and titles its badge with its tooltip', function (): void {
        $page = $this->visit('/navigation-tree/card-index');
        $group = $page->filter(Selectors::navigationGroup('Novels'));
        $parent = $group->filter(Selectors::NAVIGATION_ITEM_WITH_ACTIVE_CHILD);

        expect($group->filter(Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toBe(['Loan desk', 'Shelved', 'Card Index Page'])
            ->and($parent->filter(Selectors::NAVIGATION_CHILD_ITEMS . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toBe(['Shelved', 'Card Index Page'])
            ->and($parent->filter(SupportSelectors::BADGE)->first()->attr('title'))->toBe('Two on loan')
            ->and($page->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->attr('href'))->toBe('/navigation-tree/card-index');
    });

    it("regroups, relabels, re-icons, reorders and unnests a page through its static setters, a call on the base page moving every page that does not redeclare the static", function (): void {
        LoanDeskPage::navigationLabel('Front desk');
        LoanDeskPage::navigationIcon('support:heart');
        CardIndexPage::navigationParentItem(null);
        CardIndexPage::navigationSort(0);
        Page::navigationGroup('Lobby');

        $page = $this->visit('/navigation-tree/reading-room-page');
        $labels = fn(string $group): array => $page->filter(Selectors::navigationGroup($group) . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text());

        expect($labels('Novels'))->toBe(['Card Index Page', 'Front desk'])
            ->and($page->filter(Selectors::NAVIGATION . ' a[href="/navigation-tree/loan-desk"] svg')->text())->toBe('Heart')
            ->and($labels('Lobby'))->toBe(['Reading Room Page', 'Map Room Page'])
            ->and($page->filter(Selectors::NAVIGATION . ' ' . Selectors::UNGROUPED_NAVIGATION_GROUP))->toHaveCount(0);
    });

    it("links a page's item to its route in the panel showing it, marking it current only on that page", function (): void {
        $notes = $this->visit('/pages/notes-page');
        $settings = $this->visit('/pages/settings-page');
        $shared = $this->visit('/pages-shared/notes-page');

        expect($notes->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->attr('href'))->toBe('/pages/notes-page')
            ->and($settings->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->attr('href'))->toBe('/pages/settings-page')
            ->and($settings->filter(Selectors::NAVIGATION . ' a[href="/pages/notes-page"]:not([aria-current])'))->toHaveCount(1)
            ->and($shared->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->attr('href'))->toBe('/pages-shared/notes-page');
    });

    it('refuses a static setter on a page that does not declare the static, naming the setter, the static and the page', function (): void {
        try {
            expect(fn() => ReadingRoomPage::navigationGroup('Lobby'))
                ->toThrow(LogicException::class, ReadingRoomPage::class . '::navigationGroup() would write ' . Page::class . '::$navigationGroup and move every class sharing it; declare `protected static UnitEnum|string|null $navigationGroup` on ' . ReadingRoomPage::class . '.');
        } finally {
            Page::navigationGroup(null);
        }
    });
});

describe('routes', function (): void {
    it('routes a page at its kebab-cased class name, or at its slug, slash and all', function (): void {
        expect($this->visit('/pages/notes-page')->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page')
            ->and($this->visit('/pages/reports/monthly')->filter(Selectors::PAGE_HEADING)->text())->toBe('Monthly report');
    });

    it("names a page's route after its panel and its slug, a slash read as a dot", function (): void {
        $router = $this::getContainer()->get(UrlGeneratorInterface::class);
        $panels = $this::getContainer()->get(PanelRegistry::class);

        expect($router->generate('sylament.pages.pages.reports.monthly'))->toBe('/pages/reports/monthly')
            ->and($router->generate(MonthlyReportPage::getRouteName($panels->get('pages'))))->toBe('/pages/reports/monthly')
            ->and($router->generate(NotesPage::getRouteName($panels->get('pages-shared'))))->toBe('/pages-shared/notes-page');
    });

    it("names a page's route after its panel's domain too when the panel has two", function (): void {
        $domains = $this::getContainer()->get(PanelRegistry::class)->get('routing-domains');

        expect(NotesPage::getRouteName($domains))->toBe('sylament.routing-domains.a.routing.test.pages.notes-page');
    });
});

describe('body', function (): void {
    it('renders through the page chrome, or through a template of its own extending it', function (): void {
        $notes = $this->visit('/pages/notes-page');
        $templated = $this->visit('/pages/templated-page');

        expect($notes->filter(Selectors::PAGE . ' .sy-pa-page-header-main-ctn ' . Selectors::PAGE_CONTENT))->toHaveCount(1)
            ->and($templated->filter(Selectors::PAGE . ' .sy-pa-page-header-main-ctn ' . Selectors::PAGE_CONTENT)->text())->toBe('The Spring edition');
    });

    it("fills a child template's header, content and footer blocks from the page and the child's own variables", function (): void {
        $notes = $this->visit('/pages/notes-page');
        $templated = $this->visit('/pages/templated-page');
        $chrome = $templated->filter(Selectors::PAGE . ' .sy-pa-page-header-main-ctn');

        expect($chrome->filter('p')->first()->text())->toBe('Welcome to The Spring edition')
            ->and($chrome->filter(Selectors::PAGE_CONTENT)->text())->toBe('The Spring edition')
            ->and($chrome->filter('footer')->text())->toBe('Read Templated Page again next season.')
            ->and($templated->filter(Selectors::PAGE_HEADING))->toHaveCount(0)
            ->and($notes->filter(Selectors::PAGE . ' header.sy-pa-header'))->toHaveCount(1)
            ->and($notes->filter(Selectors::PAGE . ' footer'))->toHaveCount(0);
    });

    it("renders an application's override of its content block around the shipped body", function (): void {
        $this::bootKernel(['environment' => 'template_overrides']);

        expect($this->visit('/pages/settings-page')->filter(Selectors::PAGE_CONTENT . ' > *')->each(static fn(Crawler $element): string => $element->text()))
            ->toBe(['Every setting applies to the whole site.', 'Read on next season.']);
    });

    it('renders its default header only when it has something to head', function (): void {
        $page = $this->visit('/pages/standalone-page');

        expect($page->filter(Selectors::PAGE . ' ' . Selectors::PAGE_CONTENT))->toHaveCount(1)
            ->and($page->filter(Selectors::PAGE . ' header.sy-pa-header'))->toHaveCount(0);
    });

    it('renders the schema its content() builds inside the content area, which is empty otherwise', function (): void {
        expect($this->visit('/pages/settings-page')->filter(Selectors::PAGE . ' ' . Selectors::PAGE_CONTENT)->text())->toBe('Every setting applies to the whole site.')
            ->and($this->visit('/pages/notes-page')->filter(Selectors::PAGE . ' ' . Selectors::PAGE_CONTENT)->text())->toBe('');
    });

    it('builds its content on every live request, a redirect that renders nothing included', function (): void {
        $this->visit('/pages/settings-page');
        $onArrival = $this::getContainer()->get(HookLog::class)->hooks;

        $this->createLiveComponent(SettingsPage::class, ['panelId' => 'pages'])
            ->mountAction('leave')
            ->assertRedirect('/pages/notes-page');

        expect($onArrival)->toBe(['content'])
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['content', 'leave']);
    });

    it('puts the classes it declares on its root beside the shared ones', function (): void {
        expect($this->visit('/pages/settings-page')->filter(Selectors::PAGE . '.sy-pa-settings-page'))->toHaveCount(1)
            ->and(explode(' ', (string) $this->visit('/pages/notes-page')->filter(SupportSelectors::STANDALONE_ROOT . Selectors::PAGE)->attr('class')))->toHaveCount(2);
    });

    it('puts the attributes it declares on the document body', function (): void {
        expect($this->visit('/pages/settings-page')->filter('body[data-page="settings"]'))->toHaveCount(1)
            ->and($this->visit('/pages/notes-page')->filter('body')->attr('data-page'))->toBeNull();
    });

    it("puts the attributes it declares on the document's root, a language and a direction of its own over the shipped ones", function (): void {
        $root = $this->visit('/panel-routing/sign-in')->filter('html');
        $shipped = $this->visit('/pages/notes-page')->filter('html');

        expect([$root->attr('lang'), $root->attr('dir')])->toBe(['sk', 'rtl'])
            ->and($root->attr('data-scheme'))->toBe('sign-in')
            ->and([$shipped->attr('lang'), $shipped->attr('dir')])->toBe(['en', 'ltr']);
    });

    it('marks the document body as Sylament markup, so the scoped preflight resets its margin', function (): void {
        expect($this->visit('/pages/settings-page')->filter('body' . SupportSelectors::STANDALONE_ROOT . '[data-page="settings"]'))->toHaveCount(1)
            ->and($this->visit('/pages/notes-page')->filter('body' . SupportSelectors::STANDALONE_ROOT))->toHaveCount(1);
    });
});

describe('shell', function (): void {
    it('renders in the panel shell, and in the simple shell when it names it', function (): void {
        $notes = $this->visit('/pages/notes-page');
        $standalone = $this->visit('/pages/standalone-page');

        expect($notes->filter(Selectors::NAVIGATION))->toHaveCount(1)
            ->and($notes->filter(Selectors::TOPBAR))->toHaveCount(1)
            ->and($notes->filter(Selectors::SIMPLE_LAYOUT))->toHaveCount(0)
            ->and($standalone->filter('body ' . Selectors::SIMPLE_LAYOUT . ' ' . Selectors::PAGE))->toHaveCount(1)
            ->and($standalone->filter(Selectors::NAVIGATION))->toHaveCount(0);
    });

    it('hands its layout the data it declares, a simple shell without its topbar', function (): void {
        $page = $this->visit('/pages/standalone-page');

        expect($page->filter(Selectors::SIMPLE_LAYOUT))->toHaveCount(1)
            ->and($page->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(0)
            ->and($this->visit('/pages/notes-page')->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(1);
    });

    it("widens its content to its own width over the panel's, a width token or a class of its own", function (): void {
        expect($this->visit('/pages/notes-page')->filter(Selectors::contentWidth('5xl')))->toHaveCount(1)
            ->and($this->visit('/pages/settings-page')->filter(Selectors::contentWidth('4xl')))->toHaveCount(1)
            ->and($this->visit('/pages/templated-page')->filter(Selectors::MAIN . '.reading-width')->attr('class'))->not->toContain('sy-width-');
    });
});

describe('render hooks', function (): void {
    it("renders a hook scoped to the page's class in its document, and not in another page's", function (): void {
        $scoped = static fn(Crawler $page): int => $page->filter('[data-fixture-hook="panel scoped"], [data-fixture-hook="app-wide scoped"]')->count();

        expect($scoped($this->visit('/render-hooks/hooked-page')))->toBe(2)
            ->and($scoped($this->visit('/render-hooks/hooked-simple-page')))->toBe(0);
    });

    it('renders a hook scoped to the class a decorated page replaces, and one scoped to the decorator itself', function (): void {
        $this::bootKernel(['environment' => 'decorated_components']);
        $page = $this->visit('/decorated-pages/trellis-journal', client: $this::getContainer()->get('test.client'));

        expect(RenderHooksPanelProvider::markers($page))->toBe(['scoped to the original', 'scoped to the decorator']);
    });

    it("renders Filament's page positions at its root's edges and hands its scopes to its header's, for its own hooks alone", function (): void {
        $page = $this->visit('/render-hooks/hooked-page')->filter(Selectors::PAGE);
        $elsewhere = $this->visit('/render-hooks/gardens')->filter(Selectors::PAGE);

        expect(RenderHooksPanelProvider::markersAround($page, '.sy-pa-page-header-main-ctn', '[data-fixture-hook^="panels::page."]'))->toBe([
            'panels::page.start', '.sy-pa-page-header-main-ctn', 'panels::page.header.heading.before', 'panels::page.header.heading.after', 'panels::page.header.actions.before', 'panels::page.header.actions.after', 'panels::page.end',
        ])
            ->and($elsewhere->filter('[data-fixture-hook^="panels::page."]'))->toHaveCount(0)
            ->and($elsewhere->filter(Selectors::PAGE_HEADING))->toHaveCount(1);
    });
});

describe('hosts', function (): void {
    it('round-trips a page that declares no schema, whose content its form helpers test by default', function (): void {
        $page = $this->createLiveComponent(NotesPage::class, ['panelId' => 'pages'])->call('refresh');

        expect($page->render()->crawler()->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page')
            ->and($page->assertHasNoFormErrors())->toBe($page);
    });

    it('has its form helpers test the form schema it resolves by default', function (): void {
        $this->seed($apple = new Article('Apple'));

        $tester = $this->createLiveComponent(ListModalArticles::class, ['panelId' => 'list-pages'])
            ->callAction(TestAction::make('edit')->table($apple), data: ['title' => 'Apricot']);

        expect($tester->assertHasNoFormErrors())->toBe($tester)
            ->and($this->reload($apple)->title)->toBe('Apricot');
    });

    it('tests its form schema by default over a schema it declares before it', function (): void {
        $tester = $this->createLiveComponent(SettingsFirstPage::class);

        expect($tester->assertSchemaStateSet(['title' => 'Draft']))->toBe($tester);
    });

    it("runs the afterStateUpdated() hook of a field in the page's content() when a request writes it, though the page lists no schema", function (): void {
        $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'greeting-a']));
        $log = $this::getContainer()->get(HookLog::class);
        $remove = TextInput::configureUsing(static fn(TextInput $input): TextInput => $input
            ->live()
            ->afterStateUpdated(static function (TextInput $component, mixed $state) use ($log): void {
                $log->record('updated:' . $component->getName() . '=' . (is_scalar($state) ? (string) $state : ''));
            }));

        try {
            $client = $this::getContainer()->get('test.client');
            $client->disableReboot();

            $this->createLiveComponent(GreetingPage::class, ['panelId' => 'greeting-a'], $client)->set('data.title', 'Hello');

            expect($log->hooks)->toContain('updated:title=Hello');
        } finally {
            $remove();
        }
    });

    it("keeps a refused validation of the page's content() into the next request", function (): void {
        $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'greeting-a']));
        $remove = TextInput::configureUsing(static fn(TextInput $input): TextInput => $input->required());

        try {
            $client = $this::getContainer()->get('test.client');
            $client->disableReboot();

            $page = $this->createLiveComponent(GreetingPage::class, ['panelId' => 'greeting-a', 'validatedSchemas' => ['content']], $client)->render();

            expect($this->renderedLiveProps($page->crawler())['validatedSchemas'])->toBe(['content']);
        } finally {
            $remove();
        }
    });

    it('redraws unchanged on refresh, called or dispatched, keeping a mounted action', function (): void {
        $refreshed = $this->createLiveComponent(SettingsPage::class, ['panelId' => 'pages'])->mountAction('reset')->call('refresh')->render()->crawler();

        expect($refreshed->filter(Selectors::PAGE_HEADING)->text())->toBe('Configure the site')
            ->and($refreshed->filter(Selectors::HEADER_ACTIONS . ' ' . ActionsSelectors::trigger('reset')))->toHaveCount(1)
            ->and($refreshed->filter(ActionsSelectors::mountedModal(0) . ActionsSelectors::OPEN))->toHaveCount(1)
            ->and($this->createLiveComponent(NotesPage::class, ['panelId' => 'pages'])->emit('refresh-page')->render()->crawler()->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page');
    });
});

describe('panel', function (): void {
    it('answers for the panel it was opened in, else the default panel', function (): void {
        $subheading = fn(array $data): string => $this->createLiveComponent(OrphanPage::class, $data)->render()->crawler()->filter('p.sy-pa-header-subheading')->text();

        expect($subheading([]))->toBe('Opened in the admin panel')
            ->and($subheading(['panelId' => 'pages']))->toBe('Opened in the pages panel');
    });

    it('names its class when built outside the container, with no panel to answer for', function (): void {
        expect(fn(): Panel => new NotesPage()->getPanel())->toThrow(LogicException::class, 'The page [Sylament\Tests\Fixtures\Panels\Pages\NotesPage] was built outside the container');
    });

    it('carries the panel it was opened in, so a mounted action rebuilds the header for that panel', function (): void {
        $page = $this->createLiveComponent(SettingsPage::class, ['panelId' => 'pages'])->mountAction('reset')->call('refresh');

        expect($page->render()->crawler()->filter(Selectors::HEADER_ACTIONS . ' a')->attr('href'))->toBe('/pages/notes-page')
            ->and($this->renderedLiveProps($this->visit('/pages/templated-page'))['panelId'])->toBe('pages');
    });

    it("answers for the page's panel in every action of a batch", function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->catchExceptions(false);

        $props = $this->renderedLiveProps($this->visit('/panel-booting/booted-text-page', client: $client));
        $locate = ['name' => 'mountAction', 'args' => ['name' => 'locate']];

        $client->request('POST', '/panel-booting/booted-text-page/_live/' . str_replace('\\', ':', BootedTextPage::class) . '/_batch', ['data' => json_encode(['props' => $props, 'actions' => [$locate, $locate]], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);

        expect($client->getResponse()->getStatusCode())->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['boot', '/panel-booting/booted-text-page', '/panel-booting/booted-text-page']);
    });
});
