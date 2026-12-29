<?php

declare(strict_types=1);

use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Validation\RequiredValue;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CompanionHerb;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\HookedArticle;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\VettedBinder;
use Sylament\Tests\Fixtures\Entity\VettedBinderSheet;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers\EditDossier as AuditedEditDossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\HandedDossiers\EditDossier as HandedEditDossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers\EditDossier as VeiledEditDossier;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditActionedHerb;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditCabinet;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditHookedArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditInvoiceLine;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditLoggedHerb;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditObservatory;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditOrderLine;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditPottedPlant;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditRecordReadTitleHerb;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditRetitledHerb;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditSheetedBinder;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditTitledArticle;
use Sylament\Tests\Fixtures\Panels\Resources\VariantHerbResource;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\SecondaryEntity\Observatory;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

it('renders the edit page filled with the record', function (): void {
    $this->seed($article = new Article('Draft'));

    $page = $this->visit("/admin/articles/{$article->id}/edit");

    expect($page->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Edit Article') // the record label, not the record title
        ->and($page->filter(Selectors::field('title'))->attr('value'))->toBe('Draft')
        ->and($this->renderedLiveProps($page)['data'])->toBe(['title' => 'Draft']);
});

it('saves the edit, stays on the page and toasts', function (): void {
    $this->seed($article = new Article('Draft'));

    $this->createLiveComponent(EditArticle::class, ['record' => $article->id])
        ->fillForm(['title' => 'Published'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNoRedirect()
        ->assertNotified('Saved');

    expect($this->reload($article)->title)->toBe('Published');
});

it('leaves the row untouched when the edit is invalid', function (): void {
    $this->seed($article = new Article('Draft'));

    $this->createLiveComponent(EditArticle::class, ['record' => $article->id])
        ->fillForm(['title' => ''])
        ->call('save')
        ->assertHasFormErrors(['title' => RequiredValue::class]);

    expect($this->reload($article)->title)->toBe('Draft');
});

it("runs the save hooks in Filament's order, and a halt skips the write", function (): void {
    $this->seed($article = new HookedArticle(EditHookedArticle::HALTING_TITLE));

    $this->createLiveComponent(EditHookedArticle::class, ['record' => $article->id])
        ->fillForm(['title' => 'Published'])
        ->call('save');

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['beforeValidate', 'afterValidate', 'beforeSave'])
        ->and($this->reload($article)->title)->toBe(EditHookedArticle::HALTING_TITLE);
});

it('refuses an edited composite key and keeps the row under its key', function (string $page, object $line): void {
    $this->seed($line);

    $this->createLiveComponent($page, ['record' => RecordKey::of($this->entityManager(), $line)])
        ->fillForm(['line' => 3])
        ->call('save')
        ->assertHasFormErrors(['line']);

    expect($this->entityManager()->getRepository($line::class)->findAll())
        ->sequence(fn($stored) => $stored->toBeRecord(line: 2, note: 'First'));
})->with([
    'scalar fields' => fn(): array => [EditOrderLine::class, new OrderLine(order: 7, line: 2, note: 'First')],
    'an association plus a scalar' => fn(): array => [EditInvoiceLine::class, new InvoiceLine(new Invoice(7), line: 2, note: 'First')],
]);

it('submits its form to save, through a Save submit button beside a gray Cancel link to the listing', function (): void {
    $this->seed($article = new Article('Draft'));

    $page = $this->visit("/admin/articles/{$article->id}/edit");

    expect($page->filter(Selectors::formSubmittingTo('save')))->toHaveCount(1)
        ->and($page)->toContainButtons(Selectors::FORM_ACTIONS . ' ' . ActionsSelectors::TRIGGER, ['Save', 'Cancel'])
        ->and($page)->toContainElement(Selectors::FORM_SUBMIT_BUTTON, 'Save')
        ->and($page)->toContainElement(Selectors::FORM_ACTIONS . ' a[href="http://localhost/admin/articles"]' . SupportSelectors::GRAY, 'Cancel');
});

it('renders its content schema after the form, never inside it', function (): void {
    $this->seed($plant = new Plant('Fern'));

    $page = $this->visit("/create-shapes/potted-plants/{$plant->id}/edit");

    expect($page->filter(Selectors::PAGE)->text())->toContain(EditPottedPlant::CONTENT)
        ->and($page->filter(Selectors::FORM)->text())->not->toContain(EditPottedPlant::CONTENT)
        ->and($page->filter(Selectors::FORM . ' ~ *')->text())->toContain(EditPottedPlant::CONTENT)
        ->and($page->filter(Selectors::FORM . ' ' . Selectors::field('name'))->attr('value'))->toBe('Fern');
});

it('marks its root with the edit page, its resource and its record', function (object $record, string $uri, string $resourceClass): void {
    $this->seed($record);
    $key = RecordKey::of($this->entityManager(), $record);

    $page = $this->visit(sprintf($uri, $key));

    expect($page->filter(Selectors::PAGE . '.sy-pa-resource-edit-record-page.' . $resourceClass . "[class~=\"sy-pa-resource-record-{$key}\"]"))->toHaveCount(1);
})->with([
    'a single identifier' => fn(): array => [new Article('Draft'), '/admin/articles/%s/edit', 'sy-pa-resource-articles'],
    'a slashed slug' => fn(): array => [new VettedBinder(), '/edit-shapes/binders/sheeted/%s/edit', 'sy-pa-resource-binders-sheeted'],
    'scalar fields' => fn(): array => [new OrderLine(order: 7, line: 2, note: 'First'), '/admin/order-lines/%s/edit', 'sy-pa-resource-order-lines'],
]);

it('shows a title and a crumb of its own', function (): void {
    $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

    $page = $this->visit("/edit-shapes/variant-herbs/{$herb->id}/retitled");

    expect($page->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Tend the herb')
        ->and($page)->toContainElement(Selectors::PAGE_HEADING, 'Tend the herb')
        ->and($page)->toContainElement(SupportSelectors::CURRENT_BREADCRUMB, 'Tend');
});

it('refuses a title that reads the record before the page mounts, naming the page and the way to read it', function (): void {
    $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

    expect(fn() => $this->visit("/edit-shapes/variant-herbs/{$herb->id}/misread"))
        ->toThrow(LogicException::class, sprintf('The page [%s] has no record yet: it is read before it mounts', EditRecordReadTitleHerb::class));
});

it('answers a whitespace record key in the URL as a missing record, never as a page read before it mounts', function (): void {
    $this->seed(new Article('Draft'));

    expect(fn() => $this->visit('/admin/articles/%20/edit'))->toThrow(NotFoundHttpException::class);
});

describe('its form', function (): void {
    it("binds the resource form to the record under the edit operation, showing what only an edit shows and leaving out what an edit hides", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $form = $this->visit("/edit-shapes/variant-herbs/{$herb->id}/retitled")->filter(Selectors::FORM);

        expect($form->filter(Selectors::field('name'))->attr('value'))->toBe('Mint')
            ->and($form->text())->toContain(VariantHerbResource::EDIT_ONLY_LINE)
            ->and($form->filter(Selectors::field('latinName')))->toHaveCount(0);
    });

    it('fills through the fill mutator, between the fill hooks', function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $page = $this->visit("/edit-shapes/variant-herbs/{$herb->id}/logged");

        expect($page->filter(Selectors::field('name'))->attr('value'))->toBe('MINT')
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['beforeFill', 'mutateFormDataBeforeFill', 'afterFill']);
    });
});

describe('a save', function (): void {
    it("runs Filament's ladder in order, asks the form's own reader rebound to the page's manager, and hands the write the record already mapped", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $this->createLiveComponent(EditLoggedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->fillForm(['name' => 'bASIL'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Saved');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([
            'beforeValidate',
            'afterValidate',
            'beforeSave',
            'mutateFormDataBeforeSave',
            'key check on a ' . CompanionHerb::class . " by the reader rebound to the registry's manager",
            'handleRecordUpdate',
            'afterSave',
        ])
            ->and($this->reload($herb))->toBeRecord(name: 'Basil', latinName: 'Herba Basil');
    });

    it('toasts the title an override answers as a translatable message, translated, and none when it answers null', function (): void {
        $this->seed($article = new Article('Draft'));

        $this->createLiveComponent(EditTitledArticle::class, ['record' => $article->id])
            ->fillForm(['title' => 'Published'])
            ->call('save')
            ->assertNotified('Stored Published (translated)');

        $this->createLiveComponent(EditTitledArticle::class, ['record' => $article->id])
            ->fillForm(['title' => EditTitledArticle::SILENT_TITLE])
            ->call('save')
            ->assertNotNotified();
    });

    it('saves a record through the manager its class is mapped by', function (): void {
        $this->seed($observatory = new Observatory('Kitt Peak'));

        $this->createLiveComponent(EditObservatory::class, ['record' => $observatory->id, 'panelId' => 'secondary-manager'])
            ->fillForm(['name' => 'Mauna Kea'])
            ->call('save');

        expect($this->reload($observatory)->name)->toBe('Mauna Kea');
    });

    it('refuses by name a path its save mutator adds that no field maps, and writes nothing', function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $tester = $this->createLiveComponent(EditLoggedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->fillForm(['name' => EditLoggedHerb::UNMAPPED_NAME]);

        expect(fn() => $tester->call('save'))->toThrow(LogicException::class, sprintf('The resource page [%s] added [status] in mutateFormDataBeforeSave(), but no component of its form maps those paths, so the default write would drop them. Map each with a component for a value the user may choose, with required(false) where the record would otherwise require it, or set it on the record in handleRecordUpdate(): a user can write every field, a Hidden one included.', EditLoggedHerb::class))
            ->and($this->reload($herb))->toBeRecord(name: 'Mint', latinName: 'Mentha');
    });

    it('leaves for the URL its getRedirectUrl() answers, toasting nothing under a blank notification title', function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $this->createLiveComponent(EditRetitledHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->fillForm(['name' => 'Basil'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect('/edit-shapes/variant-herbs')
            ->assertNotNotified();

        expect($this->reload($herb))->toBeRecord(name: 'Basil');
    });

    it("keys a relationship repeater's added item by the row the flush wrote, so the next save updates it", function (): void {
        $binder = new VettedBinder();
        $binder->addSheet(new VettedBinderSheet('One'));
        $this->seed($binder);

        $tester = $this->createLiveComponent(EditSheetedBinder::class, ['record' => $binder->id, 'panelId' => 'edit-shapes'])
            ->fillForm(['sheets' => ['added' => ['heading' => 'Two']]])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertFormSet(['sheets' => ['record-1' => ['heading' => 'One'], 'record-2' => ['heading' => 'Two']]]);

        $tester->fillForm(['sheets' => ['record-2' => ['heading' => 'Three']]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($this->entityManager()->createQuery('SELECT sheet.heading FROM ' . VettedBinderSheet::class . ' sheet')->getSingleColumnResult())->toEqualCanonicalizing(['One', 'Three']);
    });

    it('refuses a violation the record raises once the state is mapped onto it, and writes nothing', function (string $path, mixed $value, string $error): void {
        $binder = new VettedBinder();
        $binder->addSheet(new VettedBinderSheet('One'));
        $binder->addSheet(new VettedBinderSheet('Two'));
        $this->seed($binder);

        $this->createLiveComponent(EditSheetedBinder::class, ['record' => $binder->id, 'panelId' => 'edit-shapes'])
            ->set($path, $value)
            ->call('save')
            ->assertHasFormErrors([$error])
            ->assertNotNotified();

        expect($this->entityManager()->createQuery('SELECT sheet.heading FROM ' . VettedBinderSheet::class . ' sheet')->getSingleColumnResult())->toEqualCanonicalizing(['One', 'Two']);
    })->with([
        "the record's own constraint, over a third sheet" => ['data.sheets.added', ['heading' => 'Three'], 'sheets'],
        "an item's own, over an overlong heading" => ['data.sheets.record-1.heading', 'Overlong', 'sheets.record-1.heading'],
    ]);
});

describe('a field its form chooses by the record', function (): void {
    beforeEach(function (): void {
        $this->seed($this->cabinet = new Cabinet(['kind' => 'steel', 'code' => '4711', 'note' => 'Behind the door']));
        $this->tester = $this->createLiveComponent(EditCabinet::class, ['record' => $this->cabinet->id, 'panelId' => 'edit-shapes']);
    });

    it('is on the page that opens, through the hook that fills it, and nothing the hook withholds is', function (): void {
        $html = (string) $this->tester->render();

        expect($html)->not->toContain('4711')->not->toContain('Behind the door')
            ->and($this->tester->render()->crawler()->filter(Selectors::field('details.code'))->attr('value'))->toBe('**11')
            ->and($this->tester->component()->data)->toBe(['details' => ['kind' => 'steel', 'code' => '**11', 'note' => null]]);
    });

    it('keeps its value in a save nobody typed before, withheld or not, and takes a new one', function (): void {
        $this->tester->call('save')->assertHasNoFormErrors();

        expect($this->reload($this->cabinet)->details)->toEqual(['kind' => 'steel', 'code' => '4711', 'note' => 'Behind the door']);

        $this->tester->fillForm(['details.code' => '0815'])->call('save')->assertHasNoFormErrors();

        expect($this->reload($this->cabinet)->details)->toEqual(['kind' => 'steel', 'code' => '0815', 'note' => 'Behind the door']);
    });

    it('is saved empty once somebody has emptied it', function (): void {
        $this->tester->fillForm(['details.code' => null])->call('save')->assertHasNoFormErrors();

        expect($this->reload($this->cabinet)->details)->toEqual(['kind' => 'steel', 'code' => null, 'note' => 'Behind the door']);
    });
});

describe('its header actions', function (): void {
    it("open a create modal blank on the resource form, and a view modal filled from the page's record and disabled, each in the form's own one column", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $create = $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->mountAction('create')
            ->assertSchemaStateSet(['name' => null, 'latinName' => null])
            ->render()
            ->crawler();

        $view = $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->mountAction('view')
            ->assertSchemaStateSet(['name' => 'Mint', 'latinName' => 'Mentha'])
            ->render()
            ->crawler();

        expect($create)->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . Selectors::field('latinName'))
            ->and($create->filter(SupportSelectors::OPEN_MODAL)->text())->not->toContain(VariantHerbResource::EDIT_ONLY_LINE)
            ->and($create)->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::ONE_COLUMN)
            ->and($view)->toContainElement(SupportSelectors::MODAL_HEADING, 'View Mint')
            ->and($view->filter(SupportSelectors::OPEN_MODAL . ' ' . Selectors::field('name') . '[disabled]')->attr('value'))->toBe('Mint')
            ->and($view)->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::ONE_COLUMN);
    });

    it("head a delete modal by the record's title, with no fields to fill", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $delete = $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->mountAction('delete')
            ->render()
            ->crawler();

        expect($delete)->toContainElement(SupportSelectors::MODAL_HEADING, 'Delete Mint')
            ->and($delete->filter(SupportSelectors::OPEN_MODAL . ' input'))->toHaveCount(0);
    });

    it("create a new record from the create modal, checked against the page's record as against any other and leaving it as it was", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->callAction('create', data: ['name' => 'Mint', 'latinName' => 'Mentha'])
            ->assertHasFormErrors(['name'])
            ->fillForm(['name' => 'Thyme', 'latinName' => 'Thymus'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        expect($this->entityManager()->getRepository(CompanionHerb::class)->findBy([], ['id' => 'ASC']))
            ->sequence(
                fn($stored) => $stored->toBeRecord(name: 'Mint', latinName: 'Mentha'),
                fn($stored) => $stored->toBeRecord(name: 'Thyme', latinName: 'Thymus'),
            );
    });

    it("embed the page's own form in the edit modal, whose submit writes nothing until the page saves what was typed", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $tester = $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->mountAction('edit');

        $page = $tester->render()->crawler();

        expect($page)->toContainElement(SupportSelectors::MODAL_HEADING, 'Edit Mint')
            ->and($page->filter(SupportSelectors::OPEN_MODAL . ' [id="form.name"]'))->toHaveCount(1)
            ->and($page->filter('[id="form.name"]'))->toHaveCount(2);

        $tester->fillForm(['name' => 'Peppermint'], form: 'form')
            ->callMountedAction()
            ->assertActionNotMounted();

        expect($this->reload($herb))->toBeRecord(name: 'Mint');

        $tester->call('save')->assertHasNoFormErrors();

        expect($this->reload($herb))->toBeRecord(name: 'Peppermint');
    });

    it('redirects a header delete to the index and removes the record', function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'));

        $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes'])
            ->callAction('delete')
            ->assertRedirect('/edit-shapes/variant-herbs');

        expect($this->entityManager()->getRepository(CompanionHerb::class)->count())->toBe(0);
    });

    it("check a form-row modal's name against the other records, never the page's own, and a create's against every record", function (): void {
        $this->seed($herb = new CompanionHerb('Mint', 'Mentha'), new CompanionHerb('Sage', 'Salvia'));

        $rename = TestAction::make('rename')->schemaComponent('form-actions', schema: 'formActions');
        $sow = TestAction::make('sow')->schemaComponent('form-actions', schema: 'formActions');
        $page = fn() => $this->createLiveComponent(EditActionedHerb::class, ['record' => $herb->id, 'panelId' => 'edit-shapes']);

        $page()->callAction($rename, data: ['name' => 'Mint'])->assertHasNoFormErrors();
        $page()->callAction($rename, data: ['name' => 'Sage'])->assertHasFormErrors(['name']);
        $page()->callAction($sow, data: ['name' => 'Mint'])->assertHasFormErrors(['name']);
    });
});

describe('its access check', function (): void {
    beforeEach(function (): void {
        $this->client = $this::getContainer()->get('test.client');
        expect($this->client)->toBeInstanceOf(KernelBrowser::class);
    });

    it('refuses the edit page without update', function (): void {
        // The dossier voter grants viewAny to ROLE_EDITOR, view on a dossier to its owner and to ROLE_AUDITOR, and update
        // to its owner alone, so the auditor passes the resource and the record ladder, and only update refuses them.
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $status = function (User $user) use ($dossier): int {
            $this->client->loginUser($user);
            $this->client->request('GET', "/authorization-desk/edited-dossiers/{$dossier->id}/edit");

            return $this->client->getResponse()->getStatusCode();
        };

        expect($status(new User('ada', ['ROLE_EDITOR'])))->toBe(200)
            ->and($status(new User('cy', ['ROLE_EDITOR', 'ROLE_AUDITOR'])))->toBe(403);
    });

    it("hides its band item from a user the voters refuse update, though the resource's canEdit() override allows every record", function (): void {
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $band = function (User $user) use ($dossier): array {
            $client = $this::getContainer()->get('test.client');
            $client->loginUser($user);

            return $this->visit("/page-gates/lenient-dossiers/{$dossier->id}", client: $client)->filter(Selectors::SUB_NAVIGATION . ' a')->each(fn(Crawler $item): string => (string) $item->attr('href'));
        };

        expect($band(new User('ada', ['ROLE_EDITOR'])))->toBe(["/page-gates/lenient-dossiers/{$dossier->id}", "/page-gates/lenient-dossiers/{$dossier->id}/edit"])
            ->and($band(new User('cy', ['ROLE_EDITOR', 'ROLE_AUDITOR'])))->toBe(["/page-gates/lenient-dossiers/{$dossier->id}"]);
    });

    it('runs its whole check once, before the form fills, so a refused load runs no fill hook', function (): void {
        // The dossier voter grants viewAny to ROLE_EDITOR and update to the dossier's owner, so the owner without
        // ROLE_EDITOR passes the page's authorizeAccess() and only the resource refuses them.
        $this->seed($dossier = new Dossier('Draft', owner: 'ada'));
        $load = function (User $user) use ($dossier): array {
            $this->client->loginUser($user);
            $this->client->request('GET', "/page-gates/handed-dossiers/{$dossier->id}/edit");

            return [$this->client->getResponse()->getStatusCode(), $this::getContainer()->get(HookLog::class)->hooks];
        };

        expect($load(new User('ada')))->toBe([403, []])
            ->and($load(new User('ada', ['ROLE_EDITOR'])))->toBe([200, ['authorizeAccess', 'beforeFill', 'mutateFormDataBeforeFill', 'afterFill']]);
    });

    it('refuses a save once its user lost update', function (): void {
        // The logbook voter grants update to the logbook's owner alone, and the page's heir hook hands the logbook over
        // after the request's access check passed and before the save runs.
        $this->seed($logbook = new Logbook('Voyage', owner: 'ada'));
        $this->client->loginUser(new User('ada'));
        $page = $this->visit("/page-gates/scribed-logbooks/{$logbook->id}/edit", client: $this->client);

        $this->client->request('POST', $page->filter(Selectors::PAGE)->attr('data-live-url-value') . '/save', ['data' => json_encode(['props' => $this->renderedLiveProps($page), 'updated' => ['heir' => 'bob', 'data.title' => 'Charted'], 'args' => []], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $kept = $this->reload($logbook);

        expect($this->client->getResponse()->getStatusCode())->toBe(403)
            ->and([$kept->title, $kept->owner])->toBe(['Voyage', 'ada']);
    });
});

describe('its redirect after a save', function (): void {
    beforeEach(function (): void {
        // The dossier voter grants viewAny to ROLE_EDITOR, view on a dossier to its owner and to ROLE_AUDITOR, and update
        // to its owner alone; the audited dossiers have no view page, the handed and the veiled ones have one, and the
        // veiled dossiers' edit page refuses through security-core's own AccessDeniedException.
        $this->seed($this->dossier = new Dossier('Draft', owner: 'ada'));
        $this->save = function (string $page, User $user, string $path, string $value): Testable {
            return $this->createLiveComponent($page, ['record' => $this->dossier->id, 'panelId' => 'page-gates'])
                ->actingAs($user)
                ->set($path, $value)
                ->call('save');
        };
    });

    it('stays on the edit page after a save the user may still edit', function (): void {
        ($this->save)(AuditedEditDossier::class, new User('ada', ['ROLE_EDITOR']), 'data.title', 'Charted')->assertNoRedirect();

        expect($this->reload($this->dossier))->toBeRecord(title: 'Charted', owner: 'ada');
    });

    it('redirects to the index after a save that revoked update, where the user may open no view page', function (string $page, User $user, string $index): void {
        ($this->save)($page, $user, 'data.owner', 'bob')->assertRedirect($index);

        expect($this->reload($this->dossier))->toBeRecord(title: 'Draft', owner: 'bob');
    })->with([
        'a view page the user may not view the record on' => fn(): array => [HandedEditDossier::class, new User('ada', ['ROLE_EDITOR']), '/page-gates/handed-dossiers'],
        'no view page, though the user may view the record' => fn(): array => [AuditedEditDossier::class, new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']), '/page-gates/audited-dossiers'],
    ]);

    it('redirects to the view page after a save that revoked update, where the user may still view the record', function (): void {
        ($this->save)(HandedEditDossier::class, new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']), 'data.owner', 'bob')->assertRedirect("/page-gates/handed-dossiers/{$this->dossier->id}");

        expect($this->reload($this->dossier))->toBeRecord(owner: 'bob');
    });

    it("leaves after a save that revoked an authorizeAccess() refusing with security-core's own AccessDeniedException", function (): void {
        ($this->save)(VeiledEditDossier::class, new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']), 'data.owner', 'bob')->assertRedirect("/page-gates/veiled-dossiers/{$this->dossier->id}");

        expect($this->reload($this->dossier))->toBeRecord(owner: 'bob');
    });
});
