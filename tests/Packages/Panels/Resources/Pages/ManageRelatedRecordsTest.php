<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFolioVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers\AuditedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers\ManageFolios as AuditedManageFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\SealedLogbooks\SealedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderJars;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderJarShelf;
use Sylament\Tests\Fixtures\Panels\Resources\Probed\ManageProbedJars;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $this->pantry = new Larder('Pantry');
    $this->pantry->addJar($this->apricot = new LarderJar('Apricot', seal: JarSeal::Wax, position: 1));
    $this->pantry->addJar($this->fig = new LarderJar('Fig', seal: JarSeal::Screw, position: 2));
    $this->pantry->addJar($this->quince = new LarderJar('Quince', seal: JarSeal::Wax, position: 3));
    $this->pantry->addBin(new LarderBin('B1'));

    $this->cellar = new Larder('Cellar');
    $this->cellar->addJar($this->plum = new LarderJar('Plum', position: 1));

    $this->seed($this->pantry, $this->cellar);

    $this->page = fn(string $class): Testable => $this->createLiveComponent($class, ['record' => $this->pantry->id, 'panelId' => 'related']);
    $this->labels = static fn(Crawler $page): array => $page->filter(TablesSelectors::columnCells('label'))->each(static fn(Crawler $cell): string => $cell->text());
});

it('lists the jars of the larder its URL names and of no other, inside the page chrome its root is classed for', function (): void {
    $page = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");

    expect(($this->labels)($page))->toBe(['Apricot', 'Fig', 'Quince'])
        ->and($page->filter(Selectors::PAGE . ".sy-pa-resource-manage-related-records-page.sy-pa-resource-stocked-larders.sy-pa-resource-record-{$this->pantry->id}"))->toHaveCount(1)
        ->and($page)->toContainElement(Selectors::PAGE_HEADING)
        ->toContainElement(Selectors::HEADER_ACTIONS)
        ->toContainElement(Selectors::SUB_NAVIGATION);
});

it("renders the related-records page's table positions around its table, with the page's scopes", function (): void {
    expect(RenderHooksPanelProvider::markersAround($this->visit("/related/stocked-larders/{$this->pantry->id}/jars")->filter(Selectors::PAGE_CONTENT), TablesSelectors::TABLE))
        ->toBe(['panels::resource.pages.manage-related-records.table.before', TablesSelectors::TABLE, 'panels::resource.pages.manage-related-records.table.after']);
});

it('heads the page "Manage <owner> <relationship title>", titles its document so with the owner\'s record label, and ends its breadcrumbs with the relationship title, unless the page names its own', function (string $page, string $heading, string $documentTitle, string $breadcrumb): void {
    $crawler = $this->visit("/related/stocked-larders/{$this->pantry->id}/{$page}");

    expect($crawler->filter(Selectors::PAGE_HEADING)->text())->toBe($heading)
        ->and($crawler->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith($documentTitle)
        ->and($crawler->filter(SupportSelectors::BREADCRUMB)->each(static fn(Crawler $crumb): string => $crumb->text()))->toBe(['Larders', 'Pantry', $breadcrumb]);
})->with([
    'neither' => ['jars', 'Manage Pantry Preserve Jars', 'Manage Larder Preserve Jars', 'Preserve Jars'],
    'a title' => ['shelf', 'Pantry shelf', 'Pantry shelf', 'Jar shelf'],
    'a breadcrumb' => ['bins', 'Manage Pantry Bins', 'Manage Larder Bins', 'Every bin'],
]);

it("lists itself in its record's band under its relationship title, else the association's name, with the stack icon, never the related resource's icon, active on its own URL, unless it names its own label or icon", function (): void {
    $page = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");
    $items = $page->filter(Selectors::SUB_NAVIGATION . ' a');

    expect($items->each(static fn(Crawler $item): string => $item->filter(Selectors::NAVIGATION_ITEM_LABEL)->text()))->toBe(['Jars', 'Jar shelf', 'Bin store'])
        ->and($items->each(static fn(Crawler $item): string => $item->filter(SupportSelectors::ICON . ' title')->text()))->toBe(['rectangle-stack', 'check-circle', 'rectangle-stack'])
        ->and($page->filter(Selectors::ACTIVE_SUB_NAVIGATION_ITEM)->text())->toBe('rectangle-stack Jars')
        ->and($page->filter(Selectors::pageWithSubNavigation()))->toHaveCount(1);
});

it('shows its tab strip above the table on the first tab, and a page declaring no tabs none', function (): void {
    $jars = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");
    $bins = $this->visit("/related/stocked-larders/{$this->pantry->id}/bins");

    expect($jars)->toContainButtons(SchemasSelectors::TAB, ['All', 'Waxed'])
        ->toContainElement(SchemasSelectors::SELECTED_TAB, 'All')
        ->and($bins->filter(SchemasSelectors::TAB))->toHaveCount(0)
        ->and($bins->filter(TablesSelectors::ROW))->toHaveCount(1);
});

it('opens sorted, searched, filtered and on the tab its URL names, and unsorted on a direction it does not know', function (string $query, array $labels, string $sortState): void {
    $page = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars?{$query}");

    expect(($this->labels)($page))->toBe($labels)
        ->and($page->filter(TablesSelectors::sortState('label', $sortState)))->toHaveCount(1);
})->with([
    'a tab and a sort' => ['tab=waxed&sort=label:desc', ['Quince', 'Apricot'], 'descending'],
    'a search' => ['search=ig', ['Fig'], 'none'],
    'a filter' => ['filters[seal][value]=screw', ['Fig'], 'none'],
    'a direction it does not know' => ['sort=label:sideways', ['Apricot', 'Fig', 'Quince'], 'none'],
]);

it('opens grouped by a group its table offers, ungrouped by one it does not, and carries no grouping for a blank one', function (string $grouping, int $groups, ?string $published): void {
    $page = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars?grouping={$grouping}");

    expect($page->filter(TablesSelectors::GROUP_HEADER_ROW))->toHaveCount($groups)
        ->and($this->renderedLiveProps($page)['tableGrouping'])->toBe($published)
        ->and(($this->labels)($page))->toHaveCount(3);
})->with([
    'an offered group' => ['seal', 2, 'seal'],
    'a group it does not offer' => ['position', 0, null],
    'a blank one' => ['', 0, null],
]);

describe('the owner is the page record', function (): void {
    it("creates a jar of the owner from its header in a modal on the page's form, labeled by the listed records", function (): void {
        $tester = ($this->page)(ManageLarderJarShelf::class)->mountAction('create');

        expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, 'Create Larder Jar')
            ->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::INPUT);

        $tester->fillForm(['label' => 'Damson'])->callMountedAction()->assertActionNotMounted();

        $damson = $this->entityManager()->getRepository(LarderJar::class)->findOneBy(['label' => 'Damson']);

        expect($damson->larder->id)->toBe($this->pantry->id);

        $tester->assertCanSeeTableRecords([$damson]);
    });

    it("renames the owner from its header, the modal headed by the owner's title and filled from it", function (): void {
        $tester = ($this->page)(ManageLarderJars::class)->mountAction('rename');

        expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, 'Edit Pantry');

        $tester->assertSchemaStateSet(['name' => 'Pantry'])
            ->fillForm(['name' => 'Still room'])
            ->callMountedAction()
            ->assertNoRedirect();

        expect($this->reload($this->pantry)->name)->toBe('Still room');
    });

    it("edits and views a row's jar in modals on the page's form, headed by the listed records' label and never the owner", function (): void {
        $tester = ($this->page)(ManageLarderJarShelf::class);

        $edit = $tester->mountAction(TestAction::make('edit')->table($this->fig))->assertSchemaStateSet(['label' => 'Fig'])->render()->crawler();

        expect($edit)->toContainElement(SupportSelectors::MODAL_HEADING, 'Edit larder jar');

        $view = $tester->unmountAction()->mountAction(TestAction::make('view')->table($this->fig))->render()->crawler()->filter(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::INPUT);

        expect($view->attr('value'))->toBe('Fig')
            ->and($view->attr('disabled'))->not->toBeNull();
    });
});

it('deletes a row and stays on the page', function (): void {
    ($this->page)(ManageLarderJars::class)
        ->callAction(TestAction::make('delete')->table($this->fig))
        ->assertNoRedirect()
        ->assertCanSeeTableRecords([$this->apricot, $this->quince])
        ->assertCanNotSeeTableRecords([$this->fig]);

    expect($this->entityManager()->getRepository(LarderJar::class)->findBy(['label' => 'Fig']))->toBe([]);
});

it("deletes a row through a delete in its edit modal's footer that leaves the edit open, answering every request", function (): void {
    // No voter answers delete on a folio not titled "Shreddable", and the logbooks' resource skips authorization, so the
    // page allows it by default.
    $logbook = new Logbook('Voyage', owner: 'ada');
    $margin = new Folio('Margin', owner: 'ada');
    $margin->logbook = $logbook;
    $this->seed($logbook, $margin);

    $client = $this::getContainer()->get('test.client');
    expect($client)->toBeInstanceOf(KernelBrowser::class);
    $client->loginUser(new User('ada', ['ROLE_EDITOR']));
    $page = $this->visit("/manager-desk/unguarded-logbooks/{$logbook->id}/folios", client: $client);

    // Mounts the row's retitle, then the delete in its modal's footer, and calls it, each on a live request.
    $statuses = [];

    foreach ([['mountAction', ['name' => 'retitle', 'context' => ['table' => true, 'recordKey' => (string) $margin->id]]], ['mountAction', ['name' => 'delete']], ['callMountedAction', []]] as [$action, $args]) {
        $client->request('POST', $page->filter(Selectors::PAGE)->attr('data-live-url-value') . "/{$action}", ['data' => json_encode(['props' => $this->renderedLiveProps($page), 'args' => $args], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $statuses[] = $client->getResponse()->getStatusCode();

        if ($client->getResponse()->getStatusCode() !== 200) {
            break;
        }

        $page = new Crawler((string) $client->getResponse()->getContent());
    }

    expect($statuses)->toBe([200, 200, 200])
        ->and(array_column($this->renderedLiveProps($page)['mountedActions'], 'name'))->toBe(['retitle'])
        ->and($this->entityManager()->getRepository(Folio::class)->findBy(['title' => 'Margin']))->toBe([]);
});

describe('its access check', function (): void {
    beforeEach(function (): void {
        $this->client = $this::getContainer()->get('test.client');
        expect($this->client)->toBeInstanceOf(KernelBrowser::class);

        $this->status = function (string $uri, User $user): int {
            $this->client->loginUser($user);
            $this->client->request('GET', $uri);

            return $this->client->getResponse()->getStatusCode();
        };
    });

    it("refuses a manage-related page its related resource's canAccess() refuses, or, where no resource speaks for its records, the related class's viewAny", function (string $slug, array $allowed, array $refused): void {
        // No voter answers viewAny on a logbook, so the owner's resource allows it by default, and the logbook voter grants
        // update to the logbook's owner; the folio voter grants viewAny on the folio class to ROLE_EDITOR alone, while the
        // archived folio resource opens to ROLE_ARCHIVIST alone.
        $this->seed($logbook = new Logbook('Voyage', owner: 'ada'));
        $uri = "/page-gates/{$slug}/{$logbook->id}/folios";

        expect(($this->status)($uri, new User('ada', $allowed)))->toBe(200)
            ->and(($this->status)($uri, new User('ada', $refused)))->toBe(403);
    })->with([
        'a related resource' => ['archived-logbooks', ['ROLE_ARCHIVIST'], ['ROLE_EDITOR']],
        'no related resource' => ['managed-edited-logbooks', ['ROLE_EDITOR'], []],
    ]);

    it('refuses a non-owner under an owner record the ladder fails, whatever pages its resource has', function (string $slug, string $recordClass): void {
        // The folio voter grants viewAny on the folio class to ROLE_EDITOR, the logbook voter update on a logbook to its
        // owner alone, and the atlas voter view on an atlas to its owner alone.
        $this->seed($owner = new $recordClass('Voyage', owner: 'ada'));
        $uri = "/page-gates/{$slug}/{$owner->id}/folios";

        expect(($this->status)($uri, new User('ada', ['ROLE_EDITOR'])))->toBe(200)
            ->and(($this->status)($uri, new User('cy', ['ROLE_EDITOR'])))->toBe(403);
    })->with([
        'a list-only record whose voter answers update only' => ['managed-listed-logbooks', Logbook::class],
        'an edit-only record whose voter answers update only' => ['managed-edited-logbooks', Logbook::class],
        'a view-and-edit record whose voter answers update only' => ['managed-viewed-logbooks', Logbook::class],
        'an edit-only record whose voter answers view only' => ['managed-edited-atlases', Atlas::class],
    ]);

    it("refuses a manage-related page under an owner record its skipping resource's canView() and canEdit() overrides both refuse", function (): void {
        // The owner's resource skips authorization, so the logbook voter, which grants update to the owner alone, is never
        // asked; the folio voter grants viewAny on the folio class to ROLE_EDITOR.
        $this->seed($voyage = new Logbook('Voyage', owner: 'ada'), $sealed = new Logbook(SealedLogbookResource::SEALED, owner: 'ada'));
        $editor = new User('cy', ['ROLE_EDITOR']);

        expect(($this->status)("/page-gates/sealed-logbooks/{$voyage->id}/folios", $editor))->toBe(200)
            ->and(($this->status)("/page-gates/sealed-logbooks/{$sealed->id}/folios", $editor))->toBe(403);
    });
});

describe('its default action authorization', function (): void {
    it("asks a table action about its related record through the related resource, and a header action about the owner through the owner's resource", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The dossier voter grants viewAny to ROLE_EDITOR, view on a dossier to its owner and to ROLE_AUDITOR, and update
        // to its owner alone, and the audited dossiers' resource refuses to edit one titled "Sealed"; the folio voter
        // grants viewAny on folios to ROLE_EDITOR and answers nothing on a folio, which the sealing folio resource refuses
        // to edit when it is titled "Sealed".
        $dossier = new Dossier('Draft', owner: 'ada');
        $sealedDossier = new Dossier(AuditedDossierResource::SEALED, owner: 'ada');
        $margin = new Folio('Margin');
        $sealed = new Folio(SealingFolioResource::SEALED);
        $margin->dossier = $dossier;
        $sealed->dossier = $dossier;
        $this->seed($dossier, $sealedDossier, $margin, $sealed);
        $owner = new User('ada', ['ROLE_EDITOR']);
        $auditor = new User('cy', ['ROLE_EDITOR', 'ROLE_AUDITOR']);

        $rowActions = function (User $user) use ($client, $dossier, $margin, $sealed): array {
            $client->loginUser($user);
            $page = $this->visit("/page-gates/audited-dossiers/{$dossier->id}/folios", client: $client);
            $names = static fn(Folio $folio): array => $page->filter(TablesSelectors::row((string) $folio->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' [data-live-name-param]')->each(static fn(Crawler $trigger): ?string => $trigger->attr('data-live-name-param'));

            return ['margin' => $names($margin), 'sealed' => $names($sealed)];
        };
        $mountsHeaderEdit = function (User $user, Dossier $dossier): array {
            $tester = $this->createLiveComponent(AuditedManageFolios::class, ['record' => $dossier->id, 'panelId' => 'page-gates'])
                ->actingAs($user)
                ->mountAction('edit');

            return array_column(json_decode((string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR)['mountedActions'], 'name');
        };

        expect($rowActions($owner))->toBe(['margin' => ['edit'], 'sealed' => []])
            ->and($rowActions($auditor))->toBe(['margin' => ['edit'], 'sealed' => []])
            ->and($mountsHeaderEdit($owner, $dossier))->toBe(['edit'])
            ->and($mountsHeaderEdit($auditor, $dossier))->toBe([])
            ->and($mountsHeaderEdit($owner, $sealedDossier))->toBe([]);
    });

    it("refuses a delete nested in a row edit's modal to a user denied delete on that row, and deletes that row for one granted it", function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);

        // The logbooks' resource skips authorization, so only the relationship table's answer refuses; the shreddable
        // folio voter grants update on a folio titled "Shreddable" to ROLE_EDITOR and delete on it to ROLE_SHREDDER.
        $logbook = new Logbook('Voyage', owner: 'ada');
        $shreddable = new Folio(ShreddableFolioVoter::SHREDDABLE, owner: 'ada');
        $shreddable->logbook = $logbook;
        $this->seed($logbook, $shreddable);

        // Mounts the row's edit, then the delete in its modal's footer, and calls the top of the stack, each on a live request.
        $deleteInEdit = function (User $user) use ($client, $logbook, $shreddable): void {
            $client->loginUser($user);
            $page = $this->visit("/manager-desk/unguarded-logbooks/{$logbook->id}/folios", client: $client);

            foreach ([['mountAction', ['name' => 'edit', 'context' => ['table' => true, 'recordKey' => (string) $shreddable->id]]], ['mountAction', ['name' => 'delete']], ['callMountedAction', []]] as [$action, $args]) {
                $client->request('POST', $page->filter(Selectors::PAGE)->attr('data-live-url-value') . "/{$action}", ['data' => json_encode(['props' => $this->renderedLiveProps($page), 'args' => $args], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

                expect($client->getResponse()->getStatusCode())->toBe(200);

                $page = new Crawler((string) $client->getResponse()->getContent());
            }
        };
        $shreddables = fn(): array => $this->entityManager()->getRepository(Folio::class)->findBy(['title' => ShreddableFolioVoter::SHREDDABLE]);

        $deleteInEdit(new User('ada', ['ROLE_EDITOR']));
        $refused = $shreddables();
        $deleteInEdit(new User('ada', ['ROLE_EDITOR', 'ROLE_SHREDDER']));

        expect($refused)->toHaveCount(1)
            ->and($shreddables())->toBe([]);
    });
});

describe('the schemas a client can name', function (): void {
    it('runs no action of a form or infolist only its modals show, and mounts nothing', function (string $schemaComponent, string $action): void {
        $tester = ($this->page)(ManageProbedJars::class)->call('mountAction', ['name' => $action, 'context' => ['schemaComponent' => $schemaComponent]]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($tester->component()->mountedActions)->toBe([]);
    })->with('unshown schema actions');

    it('runs no exposed method of a form or infolist only its modals show', function (string $componentKey): void {
        ($this->page)(ManageProbedJars::class)->call('callSchemaComponentMethod', ['componentKey' => $componentKey, 'method' => 'greet', 'arguments' => ['name' => 'Ada']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with('unshown schema fields');

    it('runs the same action and exposed method inside its open create modal', function (): void {
        $tester = ($this->page)(ManageProbedJars::class)->call('mountAction', ['name' => 'create']);
        $tester->call('callSchemaComponentMethod', ['componentKey' => 'mountedActionSchema0.probe', 'method' => 'greet', 'arguments' => ['name' => 'Ada']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['greet: Ada']);

        $tester->call('mountAction', ['name' => 'publish', 'context' => ['schemaComponent' => 'mountedActionSchema0.buttons']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['publish']);
    });
});
