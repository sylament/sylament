<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\AssociateAction;
use Sylament\Actions\AttachAction;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\DetachAction;
use Sylament\Actions\DetachBulkAction;
use Sylament\Actions\DissociateAction;
use Sylament\Actions\DissociateBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Actions\Testing\TestAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Authorization\AllowedByDefault;
use Sylament\Tables\Table;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFolioVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\GuardedFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageGuardedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageLooseFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageNarrowedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageSealingFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageUnguardedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderBins;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderJars;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderJarShelf;
use Sylament\Tests\Fixtures\Panels\Resources\PreserveJarResource;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

beforeEach(function (): void {
    $this->pantry = new Larder('Pantry');
    $this->pantry->addJar($this->apricot = new LarderJar(ManageLarderJarShelf::UNVIEWABLE_LABEL, seal: JarSeal::Wax, position: 1));
    $this->pantry->addJar($this->fig = new LarderJar('Fig', seal: JarSeal::Screw, position: 2));
    $this->pantry->addJar($this->quince = new LarderJar(PreserveJarResource::UNEDITABLE_LABEL, seal: JarSeal::Wax, position: 3));
    $this->pantry->addBin($this->bin = new LarderBin('B1'));

    $this->cellar = new Larder('Cellar');
    $this->cellar->addJar($this->plum = new LarderJar('Plum', position: 1));

    $this->seed($this->pantry, $this->cellar);

    $this->page = fn(string $class, ?Larder $owner = null): Testable => $this->createLiveComponent($class, ['record' => ($owner ?? $this->pantry)->id, 'panelId' => 'related']);
    $this->labels = static fn(Crawler $page): array => $page->filter(TablesSelectors::columnCells('label'))->each(static fn(Crawler $cell): string => $cell->text());
});

it('refuses a page naming no relationship even with a related resource, naming the page and the property', function (): void {
    $unnamed = new class extends ManageRelatedRecords {
        protected static ?string $relatedResource = PreserveJarResource::class;
    };

    expect(fn(): string => $unnamed::getRelationshipName())->toThrow(LogicException::class, 'The relationship table [' . $unnamed::class . '] names no relationship — set the $relationship static property');
});

it("titles its relationship by the title it names, else by its related resource's plural label, else by the relationship's name", function (string $page, string $selector, string $title): void {
    expect($this->visit("/related/stocked-larders/{$this->pantry->id}/{$page}")->filter($selector)->last()->text())->toBe($title);
})->with([
    'a title, in the last crumb' => ['shelf', SupportSelectors::BREADCRUMB, 'Jar shelf'],
    'a related resource, in the last crumb' => ['jars', SupportSelectors::BREADCRUMB, 'Preserve Jars'],
    'neither, in the heading' => ['bins', Selectors::PAGE_HEADING, 'Manage Pantry Bins'],
]);

it("lists the owner's association, searched and sorted inside it, for whichever owner the page is mounted on, and on a page leaving its table to the trait", function (): void {
    ($this->page)(ManageLarderJars::class)
        ->assertCanSeeTableRecords([$this->apricot, $this->fig, $this->quince])
        ->assertCanNotSeeTableRecords([$this->plum])
        ->searchTable('p')
        ->assertCanSeeTableRecords([$this->apricot])
        ->assertCountTableRecords(1)
        ->searchTable('')
        ->sortTable('label', 'desc')
        ->assertCanSeeTableRecords([$this->quince, $this->fig, $this->apricot], inOrder: true);

    ($this->page)(ManageLarderJars::class, $this->cellar)
        ->assertCanSeeTableRecords([$this->plum])
        ->assertCountTableRecords(1);

    ($this->page)(ManageLarderBins::class)->assertCanSeeTableRecords([$this->bin]);
});

it('scopes the listing by the active tab', function (): void {
    ($this->page)(ManageLarderJars::class)
        ->set('activeTab', 'waxed')
        ->assertCanSeeTableRecords([$this->apricot, $this->quince])
        ->assertCanNotSeeTableRecords([$this->fig]);
});

it("opens a row's view headed by that row's jar on the related resource's infolist over its form, and a page with neither a related resource nor a form on an empty schema", function (): void {
    $view = ($this->page)(ManageLarderJars::class)->mountAction(TestAction::make('view')->table($this->fig))->render()->crawler();

    expect($view)->toContainElement(SupportSelectors::MODAL_HEADING, 'View Fig')
        ->and($view->filter(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::INPUT)->attr('value'))->toBe('Fig')
        ->and($view->filter(SupportSelectors::OPEN_MODAL)->text())->toContain(PreserveJarResource::VIEW_NOTE);

    $create = ($this->page)(ManageLarderBins::class)->mountAction('create')->assertActionMounted('create')->render()->crawler();

    expect($create)->toContainElement(SupportSelectors::MODAL_HEADING, 'Create Larder Bin')
        ->and($create->filter(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::INPUT))->toHaveCount(0);
});

it('labels the table by the related resource and lays the sortable, searchable column it declares on it', function (): void {
    $jars = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");
    $empty = $this->visit("/related/stocked-larders/{$this->cellar->id}/jars?tab=waxed");

    expect($jars->filter(TablesSelectors::sortTrigger('label')))->toHaveCount(1)
        ->and($jars->filter(TablesSelectors::SEARCH))->toHaveCount(1)
        ->and($jars->filter(Selectors::HEADER_ACTIONS . ' a')->text())->toBe('New jar')
        ->and($empty->filter(TablesSelectors::EMPTY_STATE)->text())->toContain('No preserve jars');
});

it("links each row to its related record's edit page, and with no page to open mounts the row's view, else its edit, for a row it hides the one on", function (): void {
    $jars = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");
    $shelf = $this->visit("/related/stocked-larders/{$this->pantry->id}/shelf");
    $cell = static fn(Crawler $page, LarderJar $jar): Crawler => $page->filter(TablesSelectors::cell((string) $jar->id, 'label') . ' ' . TablesSelectors::CELL_WRAPPER);

    expect($cell($jars, $this->apricot)->attr('href'))->toBe("http://localhost/related/stocked-larders/{$this->pantry->id}/preserve-jars/{$this->apricot->id}/edit")
        ->and($cell($jars, $this->fig)->attr('href'))->toBe("http://localhost/related/stocked-larders/{$this->pantry->id}/preserve-jars/{$this->fig->id}/edit")
        ->and($cell($jars, $this->quince)->nodeName())->toBe('button')
        ->and($cell($jars, $this->quince)->attr('data-live-name-param'))->toBe('view')
        ->and($cell($shelf, $this->fig)->attr('data-live-name-param'))->toBe('view')
        ->and($cell($shelf, $this->apricot)->attr('data-live-name-param'))->toBe('edit');
});

it("links each row to its related record's view page ahead of its edit page, and its view action to that page", function (): void {
    $jars = $this->visit("/related/stocked-larders/{$this->pantry->id}/viewable-jars");

    expect($jars->filter(TablesSelectors::cell((string) $this->fig->id, 'label') . ' ' . TablesSelectors::CELL_WRAPPER)->attr('href'))->toBe("http://localhost/related/viewable-jars/{$this->fig->id}")
        ->and($jars->filter(TablesSelectors::row((string) $this->fig->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' a')->each(static fn(Crawler $link): ?string => $link->attr('href')))->toBe(["http://localhost/related/viewable-jars/{$this->fig->id}/edit", "http://localhost/related/viewable-jars/{$this->fig->id}"]);
});

it("links the related create and edit actions to the related resource's pages, carrying the owner only where that resource nests under it, and leaves an action on another record or with no page a modal", function (): void {
    $jars = $this->visit("/related/stocked-larders/{$this->pantry->id}/jars");
    $flat = $this->visit("/related/stocked-larders/{$this->pantry->id}/flat-jars");

    expect($jars->filter(Selectors::HEADER_ACTIONS . ' a')->each(static fn(Crawler $link): ?string => $link->attr('href')))->toBe(["http://localhost/related/stocked-larders/{$this->pantry->id}/preserve-jars/create"])
        ->and($jars->filter(Selectors::HEADER_ACTIONS . ' button[data-live-name-param="rename"]'))->toHaveCount(1)
        ->and($jars->filter(TablesSelectors::row((string) $this->fig->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' a')->each(static fn(Crawler $link): ?string => $link->attr('href')))->toBe(["http://localhost/related/stocked-larders/{$this->pantry->id}/preserve-jars/{$this->fig->id}/edit"])
        ->and($flat->filter(TablesSelectors::row((string) $this->fig->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' a')->attr('href'))->toBe("http://localhost/related/flat-jars/{$this->fig->id}/edit")
        ->and($flat->filter(Selectors::HEADER_ACTIONS . ' a'))->toHaveCount(0)
        ->and($flat)->toContainElement(Selectors::HEADER_ACTIONS . ' button[data-live-name-param="create"]', 'New larder jar');
});

it("keeps a record URL configured for every table over the related record's page", function (): void {
    Table::configureUsing(static fn(Table $table): Table => $table->recordUrl(static fn(LarderJar $record): string => "/labels/{$record->id}"));

    expect($this->visit("/related/stocked-larders/{$this->pantry->id}/jars")->filter(TablesSelectors::cell((string) $this->fig->id, 'label') . ' ' . TablesSelectors::CELL_WRAPPER)->attr('href'))->toBe("/labels/{$this->fig->id}");
});

it("pages its listing under a parameter the page's class names, whatever identifier its table names", function (): void {
    expect(($this->labels)($this->visit("/related/stocked-larders/{$this->pantry->id}/shelf?manageLarderJarShelfPage=2")))->toBe([PreserveJarResource::UNEDITABLE_LABEL])
        ->and(($this->labels)($this->visit("/related/stocked-larders/{$this->pantry->id}/shelf?shelfPage=2")))->toBe(['Apricot', 'Fig']);
});

describe('authorization', function (): void {
    beforeEach(function (): void {
        $this->owner = new User('ada', ['ROLE_EDITOR']);
        $this->stranger = new User('bob');

        $this->dossier = new Dossier('Draft', owner: 'ada');
        $this->folio = new Folio('Margin', owner: 'ada');
        $this->sealed = new Folio(SealingFolioResource::SEALED, owner: 'ada');
        $this->folio->dossier = $this->dossier;
        $this->sealed->dossier = $this->dossier;
        $this->seed($this->dossier, $this->folio, $this->sealed);

        $this->signIn = function (User $user): void {
            $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        };

        // Mounted as the dossier's owner, whom every gate in front of the page lets in, and left signed in as them.
        $this->host = function (string $page): object {
            ($this->signIn)($this->owner);
            $host = $this->createLiveComponent($page, ['record' => $this->dossier->id, 'panelId' => 'relationship-desk'])->actingAs($this->owner)->component();
            ($this->signIn)($this->owner);

            return $host;
        };

        $this->relatedResource = fn(string $class): object => $this::getContainer()->get(ResourceRegistry::class)->get($class);

        $this->recordingChecker = fn(): AuthorizationCheckerInterface => new class ($this::getContainer()->get('security.authorization_checker')) implements AuthorizationCheckerInterface {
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
    });

    it('forwards an ability to the related resource for its records', function (): void {
        $host = ($this->host)(ManageSealingFolios::class);
        ($this->relatedResource)(SealingFolioResource::class)->setAuthorizationChecker($forwarded = ($this->recordingChecker)());

        expect($host->getAuthorizationResponse('update', $this->sealed)->isGranted)->toBeFalse()
            ->and($host->getAuthorizationResponse('update', $this->folio)->isGranted)->toBeTrue()
            ->and($host->getAuthorizationResponse('viewAny')->isGranted)->toBeTrue()
            ->and($host->getAuthorizationResponse('attach', $this->folio)->isGranted)->toBeTrue()
            ->and($host->getAuthorizationResponse('attach', $this->dossier)->isGranted)->toBeFalse()
            ->and($forwarded->asked)->toBe([['update', $this->sealed], ['update', $this->folio], ['viewAny', Folio::class], ['attach', $this->folio]]);
    });

    it('asks the record class for an action holding no record', function (): void {
        $looseHost = ($this->host)(ManageLooseFolios::class);
        $looseHost->setRelationshipTableAuthorizationChecker($own = ($this->recordingChecker)());
        $forwardingHost = ($this->host)(ManageSealingFolios::class);
        ($this->relatedResource)(SealingFolioResource::class)->setAuthorizationChecker($forwarded = ($this->recordingChecker)());

        foreach ([ViewAction::make(), EditAction::make(), DeleteAction::make(), ReplicateAction::make()] as $action) {
            $looseHost->getRelationshipTableActionAuthorizationResponse($action);
            $forwardingHost->getRelationshipTableActionAuthorizationResponse($action);
        }

        $asked = [['view', Folio::class], ['update', Folio::class], ['delete', Folio::class], ['replicate', Folio::class]];

        expect($own->asked)->toBe($asked)
            ->and($forwarded->asked)->toBe($asked);
    });

    it("asks the table's record class without a related resource, under its own switches and its panel's strictness", function (): void {
        $host = ($this->host)(ManageLooseFolios::class);
        $host->setRelationshipTableAuthorizationChecker($own = ($this->recordingChecker)());
        $asOwner = $host->getAuthorizationResponse('create')->isGranted;

        ($this->signIn)($this->stranger);
        $asStranger = $host->getAuthorizationResponse('create')->isGranted;
        $unanswered = $host->getAuthorizationResponse('delete', $this->folio);
        $demanded = ($this->host)(ManageGuardedFolios::class)->getAuthorizationResponse('delete', $this->folio);

        // The requests the host's mount sent left the token storage tracking its use, which reads the session.
        $strictRequest = new Request(attributes: ['_sylament_panel' => 'strict-authorization-desk']);
        $strictRequest->setSession(new Session(new MockArraySessionStorage()));
        $this::getContainer()->get('request_stack')->push($strictRequest);

        expect($asOwner)->toBeTrue()
            ->and($asStranger)->toBeFalse()
            ->and($unanswered)->toBeInstanceOf(AllowedByDefault::class)
            ->and($unanswered->isGranted)->toBeTrue()
            ->and($demanded->isGranted)->toBeFalse()
            ->and($own->asked)->toBe([['create', Folio::class], ['create', Folio::class], ['delete', $this->folio]])
            ->and(fn(): AccessDecision => $host->getAuthorizationResponse('delete', $this->folio))
            ->toThrow(LogicException::class, 'Strict authorization mode is enabled, but no voter answered the ability [delete] on [' . Folio::class . ']: write a voter that votes on it, or skip the authorization of [' . ManageLooseFolios::class . ']');
    });

    it("allows under the host's skipAuthorization()", function (): void {
        $host = ($this->host)(ManageUnguardedFolios::class);

        ($this->signIn)($this->stranger);

        expect($host->getAuthorizationResponse('delete', $this->folio)->isGranted)->toBeTrue()
            ->and($host->getAuthorizationResponse('create')->isGranted)->toBeTrue()
            ->and($host->getRelationshipTableSubjectAuthorizationResponse('create', Dossier::class)->isGranted)->toBeTrue()
            ->and($host->getRelationshipTableActionAuthorizationResponse(DeleteBulkAction::make())?->isGranted)->toBeTrue()
            ->and(($this->relatedResource)(GuardedFolioResource::class)->canDelete($this->folio))->toBeFalse();
    });

    it('refuses a switch its host does not declare, writing nothing', function (): void {
        expect(fn() => ManageLooseFolios::skipAuthorization())
            ->toThrow(LogicException::class, ManageLooseFolios::class . '::skipAuthorization() would write ' . ManageRelatedRecords::class . '::$shouldSkipAuthorization')
            ->and(ManageLooseFolios::shouldSkipAuthorization())->toBeFalse();
    });

    it('maps each prebuilt action to its ability', function (): void {
        $host = ($this->host)(ManageLooseFolios::class);
        $host->setRelationshipTableAuthorizationChecker($own = ($this->recordingChecker)());
        $askedBy = static function (Closure $ask) use ($own): array {
            $own->asked = [];
            $ask();

            return $own->asked;
        };

        expect([
            'view' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(ViewAction::make()->record($this->folio))),
            'edit' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(EditAction::make()->record($this->folio))),
            'delete' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(DeleteAction::make()->record($this->folio))),
            'replicate' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(ReplicateAction::make()->record($this->folio))),
            'bulk delete' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(DeleteBulkAction::make())),
            'each record of a bulk delete' => $askedBy(fn() => $host->getRelationshipTableIndividualRecordAuthorizationResponseResolver(DeleteBulkAction::make())?->__invoke($this->folio)),
            'create' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(CreateAction::make())),
            'create of another record class' => $askedBy(fn() => $host->getRelationshipTableActionAuthorizationResponse(CreateAction::make()->recordClass(Dossier::class))),
        ])->toBe([
            'view' => [['view', $this->folio]],
            'edit' => [['update', $this->folio]],
            'delete' => [['delete', $this->folio]],
            'replicate' => [['replicate', $this->folio]],
            'bulk delete' => [['deleteAny', Folio::class]],
            'each record of a bulk delete' => [['delete', $this->folio]],
            'create' => [['create', Folio::class]],
            'create of another record class' => [['create', Dossier::class]],
        ]);
    });

    it('asks no ability of a relation action its host does not override', function (): void {
        $looseHost = ($this->host)(ManageLooseFolios::class);
        $looseHost->setRelationshipTableAuthorizationChecker($own = ($this->recordingChecker)());
        $overridingHost = ($this->host)(ManageSealingFolios::class);
        ($this->relatedResource)(SealingFolioResource::class)->setAuthorizationChecker($forwarded = ($this->recordingChecker)());
        $relationActions = fn(): array => [
            AssociateAction::make(),
            AttachAction::make(),
            DetachAction::make()->record($this->folio),
            DetachAction::make(),
            DetachBulkAction::make(),
            DissociateAction::make()->record($this->folio),
            DissociateBulkAction::make(),
        ];

        expect(array_map($looseHost->getRelationshipTableActionAuthorizationResponse(...), $relationActions()))->toBe([null, null, null, null, null, null, null])
            ->and($own->asked)->toBe([])
            ->and(array_map(static fn(?AccessDecision $response): ?bool => $response?->isGranted, array_map($overridingHost->getRelationshipTableActionAuthorizationResponse(...), $relationActions())))->toBe([null, true, true, true, null, null, null])
            ->and($forwarded->asked)->toBe([['attach', Folio::class], ['detach', $this->folio], ['detach', Folio::class]]);
    });

    it("honors its host's can*() override that denies, on a relation action too, and ignores one that allows", function (): void {
        // The folio voter grants create on folios to ROLE_EDITOR, the shreddable one refuses the owner delete on a folio
        // titled "Shreddable", and no voter answers anything else on a folio, which the page then allows by default.
        $this->seed($shreddable = new Folio(ShreddableFolioVoter::SHREDDABLE, owner: 'ada'));
        $host = ($this->host)(ManageNarrowedFolios::class);
        $answers = static fn(Action ...$actions): array => array_map(static fn(Action $action): ?bool => $host->getRelationshipTableActionAuthorizationResponse($action)?->isGranted, $actions);
        $onRecord = static fn(Folio $folio): array => $answers(
            view: ViewAction::make()->record($folio),
            edit: EditAction::make()->record($folio),
            delete: DeleteAction::make()->record($folio),
            replicate: ReplicateAction::make()->record($folio),
            detach: DetachAction::make()->record($folio),
            dissociate: DissociateAction::make()->record($folio),
        );
        $deleteEach = $host->getRelationshipTableIndividualRecordAuthorizationResponseResolver(DeleteBulkAction::make());

        expect($onRecord($this->folio))->toBe(['view' => true, 'edit' => true, 'delete' => true, 'replicate' => true, 'detach' => true, 'dissociate' => true])
            ->and($onRecord($this->sealed))->toBe(['view' => false, 'edit' => false, 'delete' => false, 'replicate' => false, 'detach' => false, 'dissociate' => false])
            ->and($answers(DeleteAction::make()->record($shreddable)))->toBe([false])
            ->and($deleteEach?->__invoke($this->sealed)->isGranted)->toBeFalse()
            ->and($answers(
                create: CreateAction::make(),
                deleteAny: DeleteBulkAction::make(),
                associate: AssociateAction::make(),
                attach: AttachAction::make(),
                detachAny: DetachBulkAction::make(),
                dissociateAny: DissociateBulkAction::make(),
            ))->toBe(['create' => false, 'deleteAny' => false, 'associate' => false, 'attach' => false, 'detachAny' => false, 'dissociateAny' => false]);
    });

    it("offers no action on a row its host's can*() override refuses", function (): void {
        ($this->signIn)($this->owner);
        $page = $this->createLiveComponent(ManageNarrowedFolios::class, ['record' => $this->dossier->id, 'panelId' => 'relationship-desk'])
            ->actingAs($this->owner)
            ->refresh()
            ->render()
            ->crawler();
        $offered = static fn(Folio $folio): array => $page->filter(TablesSelectors::row((string) $folio->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' [data-live-name-param]')->each(static fn(Crawler $trigger): ?string => $trigger->attr('data-live-name-param'));

        expect($offered($this->folio))->toBe(['view', 'edit', 'delete', 'dissociate'])
            ->and($page->filter(TablesSelectors::row((string) $this->sealed->id)))->toHaveCount(1)
            ->and($offered($this->sealed))->toBe([]);
    });

    it("asks its host's can*() override about the row of a prebuilt action inside a row modal's schema", function (): void {
        $this->seed($kept = new Folio(ManageNarrowedFolios::KEPT, owner: 'ada'));
        $this->entityManager()->find(Folio::class, $kept->id)->dossier = $this->entityManager()->find(Dossier::class, $this->dossier->id);
        $this->entityManager()->flush();
        ($this->signIn)($this->owner);
        $offered = fn(Folio $folio): int => $this->createLiveComponent(ManageNarrowedFolios::class, ['record' => $this->dossier->id, 'panelId' => 'relationship-desk'])
            ->actingAs($this->owner)
            ->call('mountAction', ['name' => 'view', 'context' => ['table' => true, 'recordKey' => (string) $folio->id]])
            ->render()
            ->crawler()
            ->filter(SupportSelectors::OPEN_MODAL . ' [data-live-name-param="discard"]')
            ->count();

        expect($offered($this->folio))->toBe(1)
            ->and($offered($kept))->toBe(0);
    });

    it("asks the owner's resource about a record the page neither lists nor hangs under", function (): void {
        $host = ($this->host)(ManageLooseFolios::class);

        expect($host->getDefaultActionAuthorizationResponse(DeleteAction::make()->record(new Logbook('Ship', owner: 'ada')))?->isGranted)->toBeFalse()
            ->and($host->getDefaultActionAuthorizationResponse(DeleteAction::make()->record($this->folio))?->isGranted)->toBeTrue();
    });

    it("closes the page of a host whose canViewAny() override refuses", function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($this->owner);
        $status = function (string $page) use ($client): int {
            $client->request('GET', "/relationship-desk/managed-dossiers/{$this->dossier->id}/{$page}");

            return $client->getResponse()->getStatusCode();
        };

        expect($status('loose-folios'))->toBe(200)
            ->and($status('closed-folios'))->toBe(403);
    });

    it('refuses reordering without reorder', function (): void {
        ($this->signIn)($this->owner);
        $triggers = fn(string $page): int => $this->createLiveComponent($page, ['record' => $this->dossier->id, 'panelId' => 'relationship-desk'])
            ->actingAs($this->owner)
            ->refresh()
            ->render()
            ->crawler()
            ->filter(TablesSelectors::REORDER_TRIGGER)
            ->count();

        expect([
            'no voter answers, by default' => $triggers(ManageLooseFolios::class),
            "no voter answers, where the page demands a voter's answer, though its canReorder() allows it" => $triggers(ManageGuardedFolios::class),
        ])->toBe([
            'no voter answers, by default' => 1,
            "no voter answers, where the page demands a voter's answer, though its canReorder() allows it" => 0,
        ]);
    });

    it("keeps the related resource's own refusal to reorder", function (): void {
        ($this->signIn)($this->owner);
        $crawler = $this->createLiveComponent(ManageSealingFolios::class, ['record' => $this->dossier->id, 'panelId' => 'relationship-desk'])
            ->actingAs($this->owner)
            ->refresh()
            ->render()
            ->crawler();

        expect(($this->host)(ManageSealingFolios::class)->getAuthorizationResponse('reorder')->isGranted)->toBeTrue()
            ->and($crawler->filter(TablesSelectors::row((string) $this->folio->id)))->toHaveCount(1)
            ->and($crawler->filter(TablesSelectors::REORDER_TRIGGER))->toHaveCount(0);
    });

    it('throws for a relationship table built outside the container', function (): void {
        expect(fn(): AccessDecision => new ManageLooseFolios()->getRelationshipTableSubjectAuthorizationResponse('create', Folio::class))
            ->toThrow(LogicException::class, 'The relationship table [' . ManageLooseFolios::class . '] was built outside the container');
    });
});
