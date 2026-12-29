<?php

declare(strict_types=1);

use Sylament\Actions\DeleteAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ActionedDossiers\ActionedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ActionedDossiers\ListDossiers as ActionedListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\NarrowedDossiers\ListDossiers as NarrowedListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\NarrowedDossiers\NarrowedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\RedactedLogbooks\RedactedLogbookVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers\VeiledDossierResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditTitleKeyedArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArticles;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListScopedArticles;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListTitleKeyedArticles;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

it('reaches its resource through the container, and refuses to when it was built outside it', function (): void {
    $resource = $this->createLiveComponent(ListArticles::class)->component()->getResourceInstance();

    expect($resource)->toBeInstanceOf(ArticleResource::class)
        ->and($resource->getUrl(isAbsolute: false))->toBe('/admin/articles')
        ->and(fn(): mixed => new ListArticles()->getResourceInstance())
        ->toThrow(LogicException::class, 'The resource page [' . ListArticles::class . '] was built outside the container, so it holds no resource registry; register it as an autowired service.');
});

it("mounts a registration with an empty path on its resource's slug itself", function (): void {
    expect($this::getContainer()->get(RouterInterface::class)->getRouteCollection()->get('sylament.resource-routes.resources.title-keyed-articles.index')?->getPath())->toBe('/resource-routes/title-keyed-articles');
});

it("renders a hook scoped to its resource on the resource's edit page", function (): void {
    $this->seed($garden = new Garden('Kitchen'));

    expect($this->visit("/render-hooks/gardens/{$garden->id}/edit")->filter('main [data-fixture-hook="garden resource"]'))->toHaveCount(1)
        ->and($this->visit('/render-hooks/hooked-page')->filter('[data-fixture-hook="garden resource"]'))->toHaveCount(0);
});

describe('breadcrumbs', function (): void {
    it("trails a resource page with its resource's listing, linked, then its own crumb", function (): void {
        $page = $this->visit('/admin/articles/create');

        expect($page->filter(SupportSelectors::BREADCRUMB)->each(static fn($crumb): string => $crumb->text()))->toBe(['Articles', 'Create'])
            ->and($page->filter(SupportSelectors::LINKED_BREADCRUMB)->each(static fn($crumb): ?string => $crumb->attr('href')))->toBe(['http://localhost/admin/articles'])
            ->and($page->filter(SupportSelectors::CURRENT_BREADCRUMB)->text())->toBe('Create');
    });

    it('answers the crumb a page declares, and leaves the trail out where the page asks to', function (): void {
        $page = $this->visit('/resource-routes/articles-archive/digest');

        expect($page->filter(Selectors::PAGE_HEADING)->text())->toBe('Monthly digest')
            ->and($page->filter(SupportSelectors::BREADCRUMB)->each(static fn($crumb): string => $crumb->text()))->toBe(['Digest']);
    });

    it('crumbs a page declaring none with its title, markup and all', function (): void {
        $page = $this->visit('/resource-routes/articles-archive/notice');

        expect($page->filter(SupportSelectors::BREADCRUMB)->each(static fn($crumb): string => $crumb->text()))->toBe(['Articles', 'Archive notice'])
            ->and($page->filter(SupportSelectors::CURRENT_BREADCRUMB . ' em')->text())->toBe('notice');
    });
});

describe('host defaults', function (): void {
    it("links a create action to the resource's create page under the resource's label, and leaves one acting on another record class to mount", function (): void {
        $header = $this->visit('/resource-routes/scoped-articles')->filter(Selectors::HEADER_ACTIONS);

        expect($header->filter('a[href]')->each(static fn($link): array => [$link->text(), $link->attr('href')]))
            ->toBe([['New shortlisted article', 'http://localhost/resource-routes/scoped-articles/create']])
            ->and($header->filter(ActionsSelectors::trigger('createHooked'))->text())->toBe('New hooked article');
    });

    it("links a row's edit action to its record's edit page, and leaves a view action with no view page, or an edit action with no record, to mount", function (): void {
        $this->seed($alpha = new Article('Alpha'));

        $page = $this->visit('/resource-routes/scoped-articles');
        $row = $page->filter(TablesSelectors::row((string) $alpha->id));

        expect($row->filter(TablesSelectors::RECORD_ACTIONS . ' a[href]')->each(static fn($link): array => [$link->text(), $link->attr('href')]))
            ->toBe([['pencil-square-20-solidEdit', "http://localhost/resource-routes/scoped-articles/{$alpha->id}/edit"]])
            ->and($row->filter(ActionsSelectors::trigger('view'))->count())->toBe(1)
            ->and($page->filter(Selectors::HEADER_ACTIONS . ' ' . ActionsSelectors::trigger('edit'))->count())->toBe(1);
    });

    it("leaves an edit action on the edit page unlinked, since it would link the page to itself", function (): void {
        $this->seed($alpha = new Article('Alpha'));

        $header = $this->visit("/resource-routes/scoped-articles/{$alpha->id}/edit")->filter(Selectors::HEADER_ACTIONS);

        expect($header->filter(ActionsSelectors::trigger('edit'))->count())->toBe(1)
            ->and($header->filter('a[href]')->count())->toBe(0);
    });
});

describe('default action authorization', function (): void {
    beforeEach(function (): void {
        $this->client = $this::getContainer()->get('test.client');
        expect($this->client)->toBeInstanceOf(KernelBrowser::class);

        // The dossier voter grants create and deleteAny on the class to ROLE_EDITOR, and update and delete on a dossier
        // to its owner alone; the resource lets every user list the dossiers.
        $this->editor = new User('ada', ['ROLE_EDITOR']);
        $this->stranger = new User('cy');
        $this->seed($this->own = new Dossier('Draft', owner: 'ada'), $this->foreign = new Dossier('Ledger', owner: 'bob'));

        $this->listFor = function (User $user): Crawler {
            $this->client->loginUser($user);

            return $this->visit('/page-gates/actioned-dossiers', client: $this->client);
        };
        $this->names = static fn(Crawler $page, string $selector): array => $page->filter("{$selector} [data-live-name-param]")->each(static fn(Crawler $trigger): ?string => $trigger->attr('data-live-name-param'));
    });

    it('hides the edit action of a record the user may not update, and likewise delete, create and the bulk delete', function (): void {
        $offered = fn(User $user): array => [
            'header' => ($this->names)($page = ($this->listFor)($user), TablesSelectors::HEADER_ACTIONS),
            'toolbar' => ($this->names)($page, TablesSelectors::TOOLBAR_ACTIONS),
            'own row' => ($this->names)($page, TablesSelectors::row((string) $this->own->id) . ' ' . TablesSelectors::RECORD_ACTIONS),
            'foreign row' => ($this->names)($page, TablesSelectors::row((string) $this->foreign->id) . ' ' . TablesSelectors::RECORD_ACTIONS),
        ];

        expect($offered($this->editor))->toBe([
            'header' => ['create', 'createLogbook'],
            'toolbar' => ['delete', 'deleteOwn'],
            'own row' => ['edit', 'delete'],
            'foreign row' => [],
        ])->and($offered($this->stranger))->toBe([
            'header' => ['createLogbook'],
            'toolbar' => [],
            'own row' => [],
            'foreign row' => [],
        ]);
    });

    it("hides and refuses an action its resource's can*() override refuses, though the voters allow it", function (): void {
        // The editor owns both dossiers, so the voter grants every action; the resource refuses the sealed one.
        $this->seed($sealed = new Dossier(NarrowedDossierResource::SEALED, owner: 'ada'));
        $this->client->loginUser($this->editor);
        $page = $this->visit('/page-gates/narrowed-dossiers', client: $this->client);
        $offered = fn(Dossier $dossier): array => ($this->names)($page, TablesSelectors::row((string) $dossier->id) . ' ' . TablesSelectors::RECORD_ACTIONS);
        $delete = fn(Dossier $dossier): Testable => $this->createLiveComponent(NarrowedListDossiers::class, ['panelId' => 'page-gates'], client: $this->client)
            ->actingAs($this->editor)
            ->mountAction(TestAction::make('delete')->table($dossier))
            ->call('callMountedAction');

        expect($offered($this->own))->toBe(['delete', 'replicate'])
            ->and($offered($sealed))->toBe([])
            ->and(($this->names)($page, TablesSelectors::TOOLBAR_ACTIONS))->toBe([]);

        $delete($sealed);
        $delete($this->own);

        expect(array_map(static fn(Dossier $dossier): string => $dossier->title, $this->entityManager()->getRepository(Dossier::class)->findAll()))->toBe(['Ledger', NarrowedDossierResource::SEALED]);
    });

    it("draws a list page's header create action only for a user granted create", function (): void {
        $refused = ($this->listFor)($this->stranger);

        expect(($this->names)(($this->listFor)($this->editor), Selectors::HEADER_ACTIONS))->toBe(['create'])
            ->and(($this->names)($refused, Selectors::HEADER_ACTIONS))->toBe([])
            ->and($refused->filter(Selectors::HEADER_ACTIONS))->toHaveCount(0);
    });

    it("offers a create action of another record class no voter answers, under its own resource's default", function (): void {
        // No voter answers create on a logbook, so the dossiers' default allows it to a user the dossier voter refuses
        // create on a dossier, while the ordered folios, which demand a voter's answer, take Symfony's denial; the folio
        // voter lets the editor list them.
        $folios = function (): Crawler {
            $this->client->loginUser($this->editor);

            return $this->visit('/page-gates/ordered-folios', client: $this->client);
        };

        expect(($this->names)(($this->listFor)($this->stranger), TablesSelectors::HEADER_ACTIONS))->toBe(['createLogbook'])
            ->and(($this->names)($folios(), TablesSelectors::HEADER_ACTIONS))->toBe([]);
    });

    it('refuses a mounted edit action once its user lost update', function (): void {
        // Each step is a live request signed in as the editor, so the stack is read off the props each one rendered.
        $mounted = static fn(Testable $tester): array => array_column(json_decode((string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR)['mountedActions'], 'name');
        $tester = $this->createLiveComponent(ActionedListDossiers::class, ['panelId' => 'page-gates'], client: $this->client)
            ->actingAs($this->editor)
            ->mountAction(TestAction::make('edit')->table($this->own))
            ->set('mountedActionsData.0.title', 'Charted');
        $kept = $mounted($tester);

        $this->entityManager()->find(Dossier::class, $this->own->id)->owner = 'bob';
        $this->entityManager()->flush();

        $tester->call('callMountedAction');

        expect($kept)->toBe(['edit'])
            ->and($this->reload($this->own)->title)->toBe('Draft')
            ->and($mounted($tester))->toBe([]);
    });

    it('deletes in bulk only the records its user may delete, where the bulk delete asks each one', function (): void {
        $this->createLiveComponent(ActionedListDossiers::class, ['panelId' => 'page-gates'], client: $this->client)
            ->actingAs($this->editor)
            ->set('selectedTableRecords', [(string) $this->own->id, (string) $this->foreign->id])
            ->mountAction(TestAction::make('deleteOwn')->table()->bulk())
            ->call('callMountedAction');

        expect($this->entityManager()->getRepository(Dossier::class)->findAll())->toHaveCount(1)
            ->and($this->entityManager()->getRepository(Dossier::class)->find($this->foreign->id))->toBeRecord(title: 'Ledger');
    });

    it('asks the record class for a record action holding no record', function (): void {
        $page = $this::getContainer()->get(PageResolver::class)->get(ActionedListDossiers::class);
        $checker = $this::getContainer()->get('security.authorization_checker');
        $recording = new class ($checker) implements AuthorizationCheckerInterface {
            /**
             * @var list<array{mixed, mixed}>
             */
            public array $asked = [];

            public function __construct(private readonly AuthorizationCheckerInterface $checker) {}

            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                $this->asked[] = [$attribute, $subject];

                return $this->checker->isGranted($attribute, $subject, $accessDecision);
            }
        };
        $this::getContainer()->get(ResourceRegistry::class)->get(ActionedDossierResource::class)->setAuthorizationChecker($recording);

        foreach ([ViewAction::make(), EditAction::make(), DeleteAction::make(), ReplicateAction::make()] as $action) {
            $page->getDefaultActionAuthorizationResponse($action);
        }

        expect($recording->asked)->toBe([['view', Dossier::class], ['update', Dossier::class], ['delete', Dossier::class], ['replicate', Dossier::class]]);
    });
});

describe('mounted action record', function (): void {
    it("refuses a header action's record key on a list page", function (Closure $key): void {
        $this->seed($alpha = new Article('Alpha'));

        $this->createLiveComponent(ListScopedArticles::class, ['panelId' => 'resource-routes'])
            ->mountAction(['name' => 'delete', 'context' => ['recordKey' => $key($alpha)]])
            ->assertActionNotMounted();
    })->with([
        "a listed row's key" => [static fn(Article $alpha): string => (string) $alpha->id],
        'a list' => [static fn(Article $alpha): array => [$alpha->id]],
        'a bool' => [static fn(): bool => true],
    ]);

    it("refuses a header action's key naming no row of the resource's own query, or malformed for the record class, without a statement of its own", function (Closure $key): void {
        $this->seed(new Article('Alpha'), $beta = new Article('Beta'));
        $tester = $this->createLiveComponent(ListScopedArticles::class, ['panelId' => 'resource-routes'])->refresh();
        $rendered = $this->statementsRun();

        $tester->call('mountAction', ['name' => 'delete', 'context' => ['recordKey' => $key($beta)]]);

        expect($this->statementsRun())->toBe($rendered);

        $tester->assertActionNotMounted();
    })->with([
        'a row outside its scope' => [static fn(Article $beta): string => (string) $beta->id],
        'no row at all' => [static fn(): string => '999'],
        'a key malformed for the record class' => [static fn(): string => 'abc'],
    ]);

    it("acts on the row a table action's key names, whatever property the resource keys its URLs by", function (): void {
        $this->seed($alpha = new Article('Alpha'), $beta = new Article('Beta'));

        $this->createLiveComponent(ListTitleKeyedArticles::class, ['panelId' => 'resource-routes'])
            ->callAction(TestAction::make('delete')->table($alpha))
            ->assertCanSeeTableRecords([$beta])
            ->assertCanNotSeeTableRecords([$alpha]);
    });

    it("acts on its form's record from a field action, whatever property the resource keys its URLs by", function (): void {
        $this->seed($alpha = new Article('Alpha'));

        $trigger = $this->visit('/resource-routes/title-keyed-articles/Alpha/edit')->filter(ActionsSelectors::trigger('shout'));
        $context = json_decode((string) $trigger->attr('data-live-context-param'), true);

        expect($context)->toBe(['recordKey' => (string) $alpha->id, 'schemaComponent' => 'form.title']);

        $this->createLiveComponent(EditTitleKeyedArticle::class, ['record' => 'Alpha', 'panelId' => 'resource-routes'])
            ->mountAction(['name' => 'shout', 'context' => $context])
            ->assertFormSet(['title' => 'ALPHA']);
    });

    it("mounts a record page's header action on the key it mints for the page's record, refusing another record's", function (): void {
        $this->seed($alpha = new Article('Alpha'), $beta = new Article('Beta'));

        $trigger = $this->visit('/resource-routes/title-keyed-articles/Alpha/edit')->filter(Selectors::HEADER_ACTIONS . ' ' . ActionsSelectors::trigger('delete'));
        $context = json_decode((string) $trigger->attr('data-live-context-param'), true);
        $edit = fn(): Testable => $this->createLiveComponent(EditTitleKeyedArticle::class, ['record' => 'Alpha', 'panelId' => 'resource-routes']);

        expect($context)->toBe(['recordKey' => (string) $alpha->id]);

        $edit()->call('mountAction', ['name' => 'delete', 'context' => ['recordKey' => (string) $beta->id]])->call('callMountedAction');

        expect($this->entityManager()->getRepository(Article::class)->count())->toBe(2);

        $edit()->call('mountAction', ['name' => 'delete', 'context' => $context])->call('callMountedAction');

        expect($this->entityManager()->getRepository(Article::class)->findAll())->toHaveCount(1)
            ->and($this->entityManager()->getRepository(Article::class)->find($beta->id))->toBeRecord(title: 'Beta');
    });
});

describe('a custom record page', function (): void {
    it('mounts the record its route names, rendering it in a template of its own under its own crumb', function (): void {
        $this->seed($alpha = new Article('Alpha'));

        $page = $this->visit("/resource-routes/scoped-articles/{$alpha->id}/preview");

        expect($page->filter(Selectors::PAGE . ' ' . Selectors::PAGE_CONTENT)->text())->toBe('Alpha')
            ->and($page->filter(SupportSelectors::BREADCRUMB)->each(static fn($crumb): string => $crumb->text()))->toBe(['Shortlisted Articles', 'Preview']);
    });

    it("fills a URL of its resource with its own record, but neither the listing's nor one naming a record of its own", function (): void {
        $this->seed($alpha = new Article('Alpha'));

        $header = $this->visit("/resource-routes/scoped-articles/{$alpha->id}/preview")->filter(Selectors::HEADER_ACTIONS);

        expect($header->filter('a[href]')->each(static fn($link): array => [$link->text(), $link->attr('href')]))->toBe([
            ['Editor', "http://localhost/resource-routes/scoped-articles/{$alpha->id}/edit"],
            ['Listing', 'http://localhost/resource-routes/scoped-articles'],
            ['Featured', 'http://localhost/resource-routes/scoped-articles/featured/edit'],
        ]);
    });

    it("refuses a custom record page's record through the ladder", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The dossier voter grants view and update on a dossier to its owner alone, and viewAny to ROLE_EDITOR.
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $status = function (User $user) use ($client, $dossier): int {
            $client->loginUser($user);
            $client->request('GET', "/authorization-desk/viewed-dossiers/{$dossier->id}");

            return $client->getResponse()->getStatusCode();
        };

        expect($status(new User('ada', ['ROLE_EDITOR'])))->toBe(200)
            ->and($status(new User('cy', ['ROLE_EDITOR'])))->toBe(403);
    });

    it("refuses a page registered under view, and hides its band item, where its resource's canView() denies a record the ladder passes", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The dossier voter grants viewAny to ROLE_EDITOR and view and update on a dossier to its owner; the veiled
        // dossiers' resource refuses to view one titled "Veiled", so the ladder passes its owner there on update alone.
        $this->seed($draft = new Dossier('Draft', owner: 'ada'), $veiled = new Dossier(VeiledDossierResource::VEILED, owner: 'ada'));
        $client->loginUser(new User('ada', ['ROLE_EDITOR']));
        $status = static function (string $uri) use ($client): int {
            $client->request('GET', $uri);

            return $client->getResponse()->getStatusCode();
        };
        $band = fn(Dossier $dossier): array => $this->visit("/page-gates/veiled-dossiers/{$dossier->id}/edit", client: $client)
            ->filter(Selectors::SUB_NAVIGATION . ' a')
            ->each(static fn(Crawler $item): string => (string) $item->attr('href'));

        expect($status("/page-gates/veiled-dossiers/{$veiled->id}"))->toBe(403)
            ->and($status("/page-gates/veiled-dossiers/{$draft->id}"))->toBe(200)
            ->and($band($veiled))->toBe(["/page-gates/veiled-dossiers/{$veiled->id}/edit"])
            ->and($band($draft))->toBe(["/page-gates/veiled-dossiers/{$draft->id}", "/page-gates/veiled-dossiers/{$draft->id}/edit"]);
    });

    it("refuses a page registered under view, and hides its band item, where a voter denies view though its resource's canView() override allows the record", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The logbook voter grants update to a logbook's owner and a voter denies view on one titled "Redacted", so the
        // ladder passes its owner there on update alone; the redacted logbooks' resource answers canView() true for all.
        $this->seed($draft = new Logbook('Draft', owner: 'ada'), $redacted = new Logbook(RedactedLogbookVoter::REDACTED, owner: 'ada'));
        $client->loginUser(new User('ada'));
        $status = static function (string $uri) use ($client): int {
            $client->request('GET', $uri);

            return $client->getResponse()->getStatusCode();
        };
        $band = fn(Logbook $logbook): array => $this->visit("/page-gates/redacted-logbooks/{$logbook->id}/edit", client: $client)
            ->filter(Selectors::SUB_NAVIGATION . ' a')
            ->each(static fn(Crawler $item): string => (string) $item->attr('href'));

        expect($status("/page-gates/redacted-logbooks/{$redacted->id}"))->toBe(403)
            ->and($status("/page-gates/redacted-logbooks/{$draft->id}"))->toBe(200)
            ->and($band($redacted))->toBe(["/page-gates/redacted-logbooks/{$redacted->id}/edit"])
            ->and($band($draft))->toBe(["/page-gates/redacted-logbooks/{$draft->id}", "/page-gates/redacted-logbooks/{$draft->id}/edit"]);
    });

    it("refuses a decorator of the page registered under view as that page, where its resource's canView() denies the record", function (): void {
        $this::bootKernel(['environment' => 'decorated_components']);
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        $this->seed($draft = new Dossier('Draft', owner: 'ada'), $veiled = new Dossier(VeiledDossierResource::VEILED, owner: 'ada'));
        $client->loginUser(new User('ada', ['ROLE_EDITOR']));
        $heading = $this->visit("/page-gates/veiled-dossiers/{$draft->id}", client: $client)->filter(Selectors::PAGE_HEADING)->text();
        $client->request('GET', "/page-gates/veiled-dossiers/{$veiled->id}");

        expect($heading)->toBe('Decorated dossier')
            ->and($client->getResponse()->getStatusCode())->toBe(403);
    });

    it("refuses a page registered under view whose record the ladder refuses, though its resource's canView() allows it by default", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The logbook voter answers update alone, granted to a logbook's owner, so no voter answers view.
        $this->seed($logbook = new Logbook('Ledger', owner: 'ada'));
        $status = function (User $user) use ($client, $logbook): int {
            $client->loginUser($user);
            $client->request('GET', "/authorization-desk/viewed-logbooks/{$logbook->id}");

            return $client->getResponse()->getStatusCode();
        };

        expect($status(new User('ada')))->toBe(200)
            ->and($status(new User('cy')))->toBe(403);
    });
});

it('keeps the resource registry accessor internal', function (): void {
    $doc = new ReflectionMethod(Page::class, 'getResourceRegistry')->getDocComment();

    expect($doc)->toBeString()->toContain('@internal');
});
