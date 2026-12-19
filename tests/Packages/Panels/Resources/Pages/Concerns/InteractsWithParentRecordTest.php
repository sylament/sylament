<?php

declare(strict_types=1);

use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Tests\Fixtures\Entity\Allotment;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Greenhouse;
use Sylament\Tests\Fixtures\Entity\GreenhouseVent;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderBinNote;
use Sylament\Tests\Fixtures\Entity\LarderCrock;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Entity\Terrace;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\DossierVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers\VeiledDossierResource;
use Sylament\Tests\Fixtures\Panels\Resources\AllotmentSeedlingResource;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;
use Sylament\Tests\Fixtures\Panels\Resources\GardenSeedlingResource;
use Sylament\Tests\Fixtures\Panels\Resources\GreenhouseVentSeedlingResource;
use Sylament\Tests\Fixtures\Panels\Resources\LarderBinResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\CreateGardenSeedling;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGardenPlant;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGardenSeedling;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditLarderBinNote;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditTerraceSeedling;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListGardenSeedlings;
use Sylament\Tests\Fixtures\Panels\Resources\TerraceSeedlingResource;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;

beforeEach(function (): void {
    $this->rose = new Garden('Rose');
    $this->oak = new Garden('Oak');
    $seedlings = [];

    foreach ([[$this->rose, 'Fern'], [$this->rose, 'Sage'], [$this->rose, GardenSeedlingResource::HIDDEN_PREFIX . ' moss'], [$this->oak, 'Fennel']] as [$garden, $name]) {
        $seedlings[$name] = $seedling = new Seedling($name);
        $seedling->garden = $garden;
    }

    ['Fern' => $this->fern, 'Sage' => $this->sage, 'Fennel' => $this->fennel] = $seedlings;
    $this->hiddenMoss = $seedlings[GardenSeedlingResource::HIDDEN_PREFIX . ' moss'];

    $this->seed($this->rose, $this->oak, ...array_values($seedlings));

    $this->seedlingUrl = fn(Garden $garden, Seedling $seedling): string => "/nested/gardens/{$garden->id}/garden-seedlings/{$seedling->id}/edit";
    $this->crumbs = static fn(Crawler $page): array => $page->filter(SupportSelectors::BREADCRUMB)->each(static fn(Crawler $crumb): array => [$crumb->text(), $crumb->attr('href') === null ? null : parse_url($crumb->attr('href'), PHP_URL_PATH)]);
    $this->editSeedling = fn(Seedling $seedling): mixed => $this->createLiveComponent(EditGardenSeedling::class, ['record' => $seedling->id, 'parentRecords' => ['garden' => (string) $this->rose->id], 'panelId' => 'nested']);
});

describe('the first request', function (): void {
    // A tester assigns every prop before the page resolves anything, so only a plain GET shows the record resolved under its parent at mount.
    it('resolves the record under the parent its URL names on the first GET, carrying the parent keys as one prop, and 404s a record the parent does not hold', function (): void {
        $page = $this->visit(($this->seedlingUrl)($this->rose, $this->fern));

        expect($page->filter(Selectors::field('name'))->attr('value'))->toBe('Fern')
            ->and($this->renderedLiveProps($page)['parentRecords'])->toBe(['garden' => (string) $this->rose->id])
            ->and($page->filter(Selectors::PAGE)->count())->toBe(1)
            ->and($page->filter(Selectors::PAGE)->attr('garden'))->toBeNull()
            ->and(fn(): Crawler => $this->visit(($this->seedlingUrl)($this->oak, $this->fern)))->toThrow(NotFoundHttpException::class)
            ->and(fn(): Crawler => $this->visit(($this->seedlingUrl)($this->rose, $this->hiddenMoss)))->toThrow(NotFoundHttpException::class);
    });
});

describe('the chain', function (): void {
    beforeEach(function (): void {
        $this->pantry = new Larder('Pantry');
        $this->cellar = new Larder('Cellar');
        $this->pantry->addBin($bin = new LarderBin('B1'));
        $this->pantry->addBin($hiddenBin = new LarderBin(LarderBinResource::HIDDEN_PREFIX . '-9'));

        $this->cellar->addBin($cellarBin = new LarderBin('C1'));
        $bin->addNote($this->note = new LarderBinNote('Use first'));
        $hiddenBin->addNote($this->hiddenBinNote = new LarderBinNote('Spare'));
        $cellarBin->addNote($this->cellarNote = new LarderBinNote('Dry'));
        $this->seed($this->pantry, $this->cellar);

        $this->noteUrl = fn(Larder $larder, string $bin, LarderBinNote $note): string => "/nested/stocked-larders/{$larder->id}/larder-bins/{$bin}/larder-bin-notes/{$note->id}/edit";
    });

    it('resolves each ancestor root-first, scoped to the one above, refusing a key of another branch or one an ancestor hides at its own step', function (): void {
        $page = $this->visit(($this->noteUrl)($this->pantry, 'B1', $this->note));

        expect($page->filter(Selectors::field('text'))->attr('value'))->toBe('Use first')
            ->and(fn(): Crawler => $this->visit(($this->noteUrl)($this->pantry, 'C1', $this->cellarNote)))->toThrow(NotFoundHttpException::class, sprintf('Parent record [C1] not found for [%s].', LarderBinResource::class))
            ->and(fn(): Crawler => $this->visit(($this->noteUrl)($this->pantry, LarderBinResource::HIDDEN_PREFIX . '-9', $this->hiddenBinNote)))->toThrow(NotFoundHttpException::class, sprintf('Parent record [%s-9] not found for [%s].', LarderBinResource::HIDDEN_PREFIX, LarderBinResource::class))
            ->and(fn(): Crawler => $this->visit(($this->noteUrl)($this->pantry, 'B1', $this->cellarNote)))->toThrow(NotFoundHttpException::class);
    });

    it('costs one statement per ancestor and one for the record on a GET, its breadcrumbs included', function (): void {
        $this->visit(($this->noteUrl)($this->pantry, 'B1', $this->note));

        expect($this->statementsRun())->toHaveCount(3);
    });

    it('resolves the chain again on every live request, so a request after an ancestor moved away 404s', function (): void {
        $tester = $this->createLiveComponent(EditLarderBinNote::class, ['record' => $this->note->id, 'parentRecords' => ['larder' => (string) $this->pantry->id, 'bin' => 'B1'], 'panelId' => 'nested']);

        expect($tester->render()->crawler()->filter(Selectors::field('text'))->attr('value'))->toBe('Use first');

        $bin = $this->entityManager()->find(LarderBin::class, 'B1');
        $bin->larder = $this->entityManager()->find(Larder::class, $this->cellar->id);
        $this->entityManager()->flush();

        expect(fn(): mixed => $tester->refresh())->toThrow(NotFoundHttpException::class, sprintf('Parent record [B1] not found for [%s].', LarderBinResource::class));
    });

    it("answers the record above the page, the very instance the page's record points at, and none on a page nesting under nothing", function (): void {
        $page = ($this->editSeedling)($this->fern)->component();
        $this->seed($article = new Article('Draft'));
        $flatPage = $this->createLiveComponent(EditArticle::class, ['record' => $article->id])->component();

        expect($page->getParentRecord())->toBeInstanceOf(Garden::class)
            ->and($page->getParentRecord()?->id)->toBe($this->rose->id)
            ->and($page->getRecord()->garden)->toBe($page->getParentRecord())
            ->and($page->getParentResourceInstance())->toBeInstanceOf(GardenResource::class)
            ->and($flatPage->getParentRecord())->toBeNull()
            ->and($flatPage->getParentResourceInstance())->toBeNull();
    });
});

describe('the parent title', function (): void {
    it("titles the parent by its resource's title attribute, else by its record label, and refuses on a page nesting under nothing", function (): void {
        $terrace = new Terrace(estate: 1, number: 2);
        $terrace->seedlings->add($thyme = new Seedling('Thyme'));

        $thyme->terrace = $terrace;
        $this->seed($terrace, $thyme, $article = new Article('Draft'));

        $terracePage = $this->createLiveComponent(EditTerraceSeedling::class, ['record' => $thyme->id, 'parentRecords' => ['terrace' => RecordKey::of($this->entityManager(), $terrace)], 'panelId' => 'nested'])->component();
        $flatPage = $this->createLiveComponent(EditArticle::class, ['record' => $article->id])->component();

        expect(($this->editSeedling)($this->fern)->component()->getParentRecordTitle())->toBe('Rose')
            ->and($terracePage->getParentRecordTitle())->toBe('Terrace')
            ->and(fn(): string => $flatPage->getParentRecordTitle())->toThrow(LogicException::class, sprintf('The page [%s] belongs to a resource that names no parent, so it has no parent record to title.', EditArticle::class));
    });
});

describe('the scope', function (): void {
    it("refuses a record key on a nested record page's header action, whichever seedling it names, deleting none", function (Closure $seedling): void {
        ($this->editSeedling)($this->fern)
            ->mountAction(['name' => 'delete', 'context' => ['recordKey' => (string) $seedling($this)->id]])
            ->assertActionNotMounted()
            ->call('callMountedAction');

        expect($this->entityManager()->getRepository(Seedling::class)->count())->toBe(4);
    })->with([
        'another parent' => [static fn(object $test): Seedling => $test->fennel],
        'hidden' => [static fn(object $test): Seedling => $test->hiddenMoss],
        'a sibling under the same parent' => [static fn(object $test): Seedling => $test->sage],
        "the page's own" => [static fn(object $test): Seedling => $test->fern],
    ]);
});

describe('the urls it mints', function (): void {
    it("trails each ancestor's listing and record before its own listing, unlinking a crumb whose URL the trail already spends", function (): void {
        expect(($this->crumbs)($this->visit(($this->seedlingUrl)($this->rose, $this->fern))))->toBe([
            ['Gardens', '/nested/gardens'],
            ['Rose', "/nested/gardens/{$this->rose->id}/edit"],
            ['Seedlings', null],
            ['Fern', ($this->seedlingUrl)($this->rose, $this->fern)],
            ['Edit', null],
        ]);
    });

    it('trails a chain three deep, linking each record crumb to its view, else its edit page, else nowhere', function (): void {
        $pantry = new Larder('Pantry');
        $pantry->addBin($bin = new LarderBin('B1'));

        $bin->addNote($note = new LarderBinNote('Use first'));
        $this->seed($pantry);

        expect(($this->crumbs)($this->visit("/nested/stocked-larders/{$pantry->id}/larder-bins/B1/larder-bin-notes/{$note->id}/edit")))->toBe([
            ['Larders', '/nested/stocked-larders'],
            ['Pantry', null],
            ['Larder Bins', "/nested/stocked-larders/{$pantry->id}/bins"],
            ['B1', "/nested/stocked-larders/{$pantry->id}/larder-bins/B1/edit"],
            ['Notes', null],
            ['Use first', "/nested/stocked-larders/{$pantry->id}/larder-bins/B1/larder-bin-notes/{$note->id}/edit"],
            ['Edit', null],
        ]);
    });

    it("unlinks its listing where it falls back to a listing two crumbs back, leaving that crumb's label and link as they were", function (): void {
        $pantry = new Larder('Pantry');
        $pantry->addCrock(new LarderCrock(shelf: 'top', label: 'Honey'));
        $this->seed($pantry);

        $url = "/nested/stocked-larders/{$pantry->id}/stocked-crocks/{$pantry->id}~top/edit";

        expect(($this->crumbs)($this->visit($url)))->toBe([
            ['Larders', '/nested/stocked-larders'],
            ['Pantry', null],
            ['Larder Crocks', null],
            ['Honey', $url],
            ['Edit', null],
        ]);
    });

    it("links an ancestor crumb to its view page where the user may view the record, else to its edit page where they may edit it, else to nothing", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The dossier voter grants viewAny to ROLE_EDITOR, view on a dossier to its owner and to ROLE_AUDITOR, and update
        // to its owner alone, and the folio voter viewAny on folios to ROLE_EDITOR. The veiled dossiers have a view page
        // and an edit page, and their resource refuses to view one titled "Veiled"; the edited dossiers have an edit page,
        // no view page.
        $this->seed($draft = new Dossier('Draft', owner: 'ada'), $veiled = new Dossier(VeiledDossierResource::VEILED, owner: 'ada'));
        $crumb = function (string $uri, User $user) use ($client): array {
            $client->loginUser($user);

            return ($this->crumbs)($this->visit($uri, client: $client))[1];
        };
        $owner = new User('ada', ['ROLE_EDITOR']);

        expect($crumb("/page-gates/veiled-dossiers/{$draft->id}/folios", $owner))->toBe(['Draft', "/page-gates/veiled-dossiers/{$draft->id}"])
            ->and($crumb("/page-gates/veiled-dossiers/{$veiled->id}/folios", $owner))->toBe(['Veiled', "/page-gates/veiled-dossiers/{$veiled->id}/edit"])
            ->and($crumb("/authorization-desk/edited-dossiers/{$draft->id}/folios", $owner))->toBe(['Draft', "/authorization-desk/edited-dossiers/{$draft->id}/edit"])
            ->and($crumb("/authorization-desk/edited-dossiers/{$draft->id}/folios", new User('cy', ['ROLE_EDITOR', 'ROLE_AUDITOR'])))->toBe(['Draft', null]);
    });

    it('fills its own record and parent keys into a URL of its resource, with nothing left to guess', function (): void {
        $page = ($this->editSeedling)($this->fern)->component();

        expect($page->getResourceUrl('edit', isAbsolute: false, panel: 'nested', shouldGuessMissingParameters: false))->toBe(($this->seedlingUrl)($this->rose, $this->fern))
            ->and($page->getResourceUrl(isAbsolute: false, panel: 'nested', shouldGuessMissingParameters: false))->toBe("/nested/gardens/{$this->rose->id}/edit");
    });

    it("lands a delete on the parent's page and a create on the new record's nested edit page, its parent keys threaded", function (): void {
        ($this->editSeedling)($this->fern)
            ->mountAction('delete')
            ->call('callMountedAction', ['arguments' => []])
            ->assertRedirect("/nested/gardens/{$this->rose->id}/edit");

        $create = $this->createLiveComponent(CreateGardenSeedling::class, ['parentRecords' => ['garden' => (string) $this->rose->id], 'panelId' => 'nested'])
            ->fillForm(['name' => 'Basil'])
            ->call('create');

        $basil = $this->entityManager()->getRepository(Seedling::class)->findOneBy(['name' => 'Basil']);

        $create->assertRedirect(($this->seedlingUrl)($this->rose, $basil));

        expect($basil->garden?->id)->toBe($this->rose->id)
            ->and($this->entityManager()->find(Seedling::class, $this->fern->id))->toBeNull();
    });
});

describe('the nested list', function (): void {
    it("lists only its parent's records its own query keeps, linking each to its nested edit page, searching and sorting within them", function (): void {
        $page = $this->visit("/nested/gardens/{$this->rose->id}/garden-seedlings");
        $editLinks = $page->filter(TablesSelectors::RECORD_ACTIONS . ' a[href]')->each(static fn(Crawler $link): ?string => parse_url((string) $link->attr('href'), PHP_URL_PATH));

        expect($page->filter(TablesSelectors::columnCells('name'))->each(static fn(Crawler $cell): string => $cell->text()))->toEqualCanonicalizing(['Fern', 'Sage'])
            ->and($editLinks)->toEqualCanonicalizing([($this->seedlingUrl)($this->rose, $this->fern), ($this->seedlingUrl)($this->rose, $this->sage)]);

        $this->createLiveComponent(ListGardenSeedlings::class, ['parentRecords' => ['garden' => (string) $this->rose->id], 'panelId' => 'nested'])
            ->searchTable('Fe')
            ->assertCanSeeTableRecords([$this->fern])
            ->assertCanNotSeeTableRecords([$this->fennel, $this->sage])
            ->searchTable()
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords([$this->sage, $this->fern], inOrder: true)
            ->assertCountTableRecords(2);
    });
});

describe('creating under the parent', function (): void {
    it("creates a record in a modal joined to the page's parent, through the relationship the page answers", function (): void {
        $rose = $this->entityManager()->find(Garden::class, $this->rose->id);
        $rose->addPlant($tomato = new Plant('Tomato'));
        $this->seed($tomato, $rose);

        $this->createLiveComponent(EditGardenPlant::class, ['record' => $tomato->id, 'parentRecords' => ['gardens' => (string) $this->rose->id], 'panelId' => 'nested'])
            ->mountAction('create')
            ->set('mountedActionsData.0.name', 'Basil')
            ->call('callMountedAction', ['arguments' => []]);

        expect($this->reload($this->rose)->plants->map(static fn(Plant $plant): string => $plant->name)->toArray())->toEqualCanonicalizing(['Tomato', 'Basil']);
    });
});

describe('a parent of any width', function (): void {
    it("resolves a record under its parent's key, 404s it under another's, and mints that key into its URL, a guessed URL and the parent's crumb alike", function (string $resource, string $parameter, Closure $parents, string $parentPage): void {
        [$own, $other, $alsoSeeded] = $parents();
        $fern = new Seedling('Fern');
        $fern->{$parameter} = $own;
        $this->seed(...[...$alsoSeeded, $own, $other, $fern]);

        $registry = $this::getContainer()->get(ResourceRegistry::class);
        $child = $registry->get($resource);
        $url = $child->getUrl('edit', [$parameter => $own, 'record' => $fern], isAbsolute: false, panel: 'nested');
        $parentResource = $registry->get($child->getParentResource());
        $page = $this->visit($url);

        expect($page->filter(Selectors::field('name'))->attr('value'))->toBe('Fern')
            ->and(($this->crumbs)($page)[1][1])->toBe($parentResource->getUrl($parentPage, ['record' => $own], isAbsolute: false, panel: 'nested'))
            ->and($child->getUrl('edit', ['record' => $this->entityManager()->find(Seedling::class, $fern->id)], isAbsolute: false, panel: 'nested', shouldGuessMissingParameters: true))->toBe($url)
            ->and(fn(): Crawler => $this->visit($child->getUrl('edit', [$parameter => $other, 'record' => $fern], isAbsolute: false, panel: 'nested')))->toThrow(NotFoundHttpException::class);
    })->with([
        'two scalars' => [TerraceSeedlingResource::class, 'terrace', static fn(): array => [new Terrace(estate: 1, number: 2), new Terrace(estate: 1, number: 3), []], 'edit'],
        'an association plus a scalar' => [AllotmentSeedlingResource::class, 'allotment', static fn(): array => [new Allotment(new Garden('Rose'), number: 1), new Allotment(new Garden('Oak'), number: 1), []], 'edit'],
        'a derived identity' => [GreenhouseVentSeedlingResource::class, 'vent', static function (): array {
            $greenhouses = [new Greenhouse(Uuid::v7()), new Greenhouse(Uuid::v7())];

            return [new GreenhouseVent($greenhouses[0]), new GreenhouseVent($greenhouses[1]), $greenhouses];
        }, 'view'],
    ]);
});

describe('its access check', function (): void {
    beforeEach(function (): void {
        $this->client = $this::getContainer()->get('test.client');
        expect($this->client)->toBeInstanceOf(KernelBrowser::class);

        // The folio voter grants viewAny on the folio class to ROLE_EDITOR, so every editor passes the folios' own resource.
        $this->owner = new User('ada', ['ROLE_EDITOR']);
        $this->colleague = new User('cy', ['ROLE_EDITOR']);
        $this->status = function (string $uri, User $user): int {
            $this->client->loginUser($user);
            $this->client->request('GET', $uri);

            return $this->client->getResponse()->getStatusCode();
        };
    });

    it('refuses a nested page whose ancestor record fails the ladder, on the load and on a live request', function (): void {
        // The logbook voter answers update alone, granted to the logbook's owner.
        $this->seed($logbook = new Logbook('Voyage', owner: 'ada'));
        $uri = "/authorization-desk/edited-logbooks/{$logbook->id}/folios";

        $this->client->loginUser($this->owner);
        $page = $this->visit($uri, client: $this->client);
        $refusedLoad = ($this->status)($uri, $this->colleague);

        $this->entityManager()->find(Logbook::class, $logbook->id)->owner = 'bob';
        $this->entityManager()->flush();

        $this->client->loginUser($this->owner);
        $this->client->request('POST', (string) $page->filter(Selectors::PAGE)->attr('data-live-url-value'), ['data' => json_encode(['props' => $this->renderedLiveProps($page)], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        expect($refusedLoad)->toBe(403)
            ->and($this->client->getResponse()->getStatusCode())->toBe(403);
    });

    it('refuses a non-owner under an ancestor record the ladder fails, whatever pages its resource has', function (string $slug, string $recordClass): void {
        // The logbook voter grants update on a logbook to its owner alone, and the atlas voter view on an atlas.
        $this->seed($ancestor = new $recordClass('Voyage', owner: 'ada'));
        $uri = "/authorization-desk/{$slug}/{$ancestor->id}/folios";

        expect(($this->status)($uri, $this->owner))->toBe(200)
            ->and(($this->status)($uri, $this->colleague))->toBe(403);
    })->with([
        'a list-only record whose voter answers update only' => ['listed-logbooks', Logbook::class],
        'an edit-only record whose voter answers update only' => ['edited-logbooks', Logbook::class],
        'a view-and-edit record whose voter answers update only' => ['viewed-logbooks', Logbook::class],
        'an edit-only record whose voter answers view only' => ['edited-atlases', Atlas::class],
    ]);

    it('answers a parent key naming no record 404 before any refusal', function (): void {
        // The dossier and folio voters grant viewAny to ROLE_EDITOR alone, so both resources refuse this user.
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $stranger = new User('bob');

        expect(($this->status)("/authorization-desk/edited-dossiers/{$dossier->id}/folios", $stranger))->toBe(403)
            ->and(($this->status)('/authorization-desk/edited-dossiers/' . ($dossier->id + 1) . '/folios', $stranger))->toBe(404);
    });

    it("carries a voter's decision on the denial and keeps its reason out of both messages", function (): void {
        // The dossier voter gives every answer its reason, and grants view and update on a dossier to its owner alone.
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $uri = "/authorization-desk/edited-dossiers/{$dossier->id}/folios";

        $this->client->loginUser($this->colleague);
        $this->client->catchExceptions(false);

        try {
            $this->client->request('GET', $uri);
            $denial = null;
        } catch (AccessDeniedHttpException $exception) {
            $denial = $exception;
        } finally {
            $this->client->catchExceptions(true);
        }

        $previous = $denial?->getPrevious();

        // The denial holds the voter's decision, reason and all, while the firewall copies only its message into the 403.
        expect($previous)->toBeInstanceOf(AccessDeniedException::class)
            ->and($previous instanceof AccessDeniedException ? $previous->getAccessDecision()?->getMessage() : null)->toContain(DossierVoter::REASON)
            ->and([$denial?->getMessage(), $previous?->getMessage()])->toBe(['Access Denied.', 'Access Denied.'])
            ->and(($this->status)($uri, $this->colleague))->toBe(403);
    });
});
