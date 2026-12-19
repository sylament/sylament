<?php

declare(strict_types=1);

use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditTitleKeyedArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArticles;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListScopedArticles;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListTitleKeyedArticles;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Routing\RouterInterface;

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
});

it('keeps the resource registry accessor internal', function (): void {
    $doc = new ReflectionMethod(Page::class, 'getResourceRegistry')->getDocComment();

    expect($doc)->toBeString()->toContain('@internal');
});
