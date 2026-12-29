<?php

declare(strict_types=1);

use Sylament\Actions\EditAction;
use Sylament\Actions\Testing\TestAction;
use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Tests\Fixtures\Entity\Allotment;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderBinNote;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Entity\Terrace;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Atlases\EditAtlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ClosedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ForwardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\GuardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders\SealableLarderResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\OverridingFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\SealingFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFolioVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\GatedDesk\BinNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\GateInstances\EditStoreroomBin;
use Sylament\Tests\Fixtures\Panels\GateInstances\ParentRecordsLastBinNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\GateInstances\StaffRowsRelationManager;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\GardenSeedlingResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditAllotment;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditObservatory;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditTerrace;
use Sylament\Tests\Fixtures\Panels\Resources\Probed\ProbedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\HiddenRowsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\LinkedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\OwnerRecordLastSealableNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\PageClassLastSealableNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SealableNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SealableRowsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SproutsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\TaggedPlantsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\TelescopesRelationManager;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\SecondaryEntity\Observatory;
use Sylament\Tests\Fixtures\SecondaryEntity\Telescope;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\UX\LiveComponent\Metadata\LivePropMetadata;

beforeEach(function (): void {
    $this->garden = new Garden('Kitchen');
    $this->kale = new Seedling('Kale');
    $this->kale->garden = $this->garden;

    $this->leek = new Seedling('Leek');
    $this->leek->garden = $this->garden;

    $this->rhubarb = new Seedling('Rhubarb');
    $this->rhubarb->garden = new Garden('Orchard');

    $this->seed($this->garden, $this->kale, $this->leek, $this->rhubarb->garden, $this->rhubarb);

    $this->seedlings = fn(): object => $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations']);
});

describe('as a live component', function (): void {
    it('translates a title, badge and badge tooltip it returns as messages, in its table heading and its tab', function (): void {
        $tester = $this->createLiveComponent(SproutsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations']);
        $tab = SproutsRelationManager::getTabComponent($this->garden, EditGarden::class);

        expect($tester->render()->crawler())->toContainElement(TablesSelectors::HEADER . ' h2', 'Sprouts (translated)')
            ->and([$tab->getLabel(), $tab->getBadge(), $tab->getBadgeTooltip()])->toBe(['Sprouts (translated)', 'Sown (translated)', 'Sown this season (translated)']);
    });

    it("renders its own root with its owner's association alone, headed by its title, and sorts it", function (): void {
        $tester = ($this->seedlings)();

        expect($tester->render()->crawler()->filter(Selectors::relationManager(SeedlingsRelationManager::class)))->toHaveCount(1)
            ->and($tester->render()->crawler())->toContainElement(TablesSelectors::HEADER . ' h2', 'Seedlings');

        $tester->assertCanSeeTableRecords([$this->kale, $this->leek])
            ->assertCanNotSeeTableRecords([$this->rhubarb])
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords([$this->leek, $this->kale], inOrder: true);
    });

    it("renders Filament's positions around its table, with its scopes, on its record page and on its own live re-render", function (): void {
        $positions = ['panels::resource.relation-manager.before', TablesSelectors::TABLE, 'panels::resource.relation-manager.after'];

        expect(RenderHooksPanelProvider::markersAround($this->visit("/relations/gardens/{$this->garden->id}/edit")->filter(Selectors::relationManager(SeedlingsRelationManager::class)), TablesSelectors::TABLE))->toBe($positions)
            ->and(RenderHooksPanelProvider::markersAround(($this->seedlings)()->refresh()->render()->crawler(), TablesSelectors::TABLE))->toBe($positions);
    });

    it('keeps the owner as its key on the wire and resolves it once per request', function (): void {
        $tester = ($this->seedlings)()->sortTable('name');

        expect($tester->component()->ownerRecord)->toBe((string) $this->garden->id)
            ->and(array_filter($this->statementsRun(), static fn(string $statement): bool => str_contains($statement, ' FROM Garden ')))->toHaveCount(1);
    });

    it('applies its table() hook once to the table a request builds', function (): void {
        ($this->seedlings)()->sortTable('name');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['table']);
    });

    it('carries the owner of a composite key on the wire, listing and creating under that owner alone', function (string $pageClass, object $owner, object $neighbor, string $side): void {
        $mine = new Seedling('Kale');
        $mine->{$side} = $owner;

        $theirs = new Seedling('Rhubarb');
        $theirs->{$side} = $neighbor;
        $this->seed($owner, $neighbor, $mine, $theirs);
        $key = RecordKey::of($this->entityManager(), $owner);

        $tester = $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => $key, 'pageClass' => $pageClass, 'panelId' => 'relations'])
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs])
            ->callAction(TestAction::make('create')->table(), data: ['name' => 'Chard']);

        $chard = $this->entityManager()->getRepository(Seedling::class)->findOneBy(['name' => 'Chard']);

        expect($tester->component()->ownerRecord)->toBe($key)
            ->and(RecordKey::of($this->entityManager(), $chard->{$side}))->toBe($key);
    })->with([
        'scalar fields' => fn(): array => [EditTerrace::class, new Terrace(7, 2), new Terrace(7, 3), 'terrace'],
        'an association plus a scalar' => function (): array {
            $garden = new Garden('Allotments');

            return [EditAllotment::class, new Allotment($garden, 2), new Allotment($garden, 3), 'allotment'];
        },
    ]);

    it('refuses to resolve an owner it cannot find, with a not-found error', function (string $key, string $pageClass, string $message): void {
        expect(fn() => $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => $key, 'pageClass' => $pageClass, 'panelId' => 'relations'])->render())
            ->toThrow(NotFoundHttpException::class, $message);
    })->with([
        'a key no garden has' => ['999', EditGarden::class, 'No record matching [999] exists for the resource'],
        'no key' => ['', EditGarden::class, 'carries no owner record key to resolve'],
        'a page that is not a resource page' => ['1', Dashboard::class, 'was mounted against [' . Dashboard::class . '], which is not a resource page'],
    ]);

    it('refuses to mount for an owner its canViewForRecord() leaves out, with an access-denied error', function (): void {
        expect(fn() => $this->createLiveComponent(HiddenRowsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->render())
            ->toThrow(AccessDeniedHttpException::class);
    });

    it('refuses a live request carrying a snapshot it signed before its canViewForRecord() turned false, with a 403 and no rows', function (): void {
        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);
        // Signed in, so a refusal is the gate's 403 rather than a guest's meeting with the firewall.
        $client->loginUser(new User('ada@example.com'));

        $root = $this->createLiveComponent(SealableRowsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->render()->crawler()->filter(Selectors::relationManager(SealableRowsRelationManager::class));
        $props = $this->liveProps($root);

        $garden = $this->entityManager()->find(Garden::class, $this->garden->id);
        $garden->name = 'Sealed';
        $this->entityManager()->flush();

        $client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => $props], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        expect($client->getResponse()->getStatusCode())->toBe(403)
            ->and(new Crawler((string) $client->getResponse()->getContent())->filter(Selectors::relationManager(SealableRowsRelationManager::class)))->toHaveCount(0);
    });

    it("asks a manager's instance whether it shows for the record", function (): void {
        $signedIn = function (User $user): KernelBrowser {
            $client = $this::getContainer()->get('test.client');
            $client->loginUser($user);

            return $client;
        };
        $root = $this->visit("/gate-instances/gardens/{$this->garden->id}/edit?relation=staff", client: $signedIn(new User('ada@example.com', ['ROLE_ADMIN'])))->filter(Selectors::relationManager(StaffRowsRelationManager::class));
        $replay = function (User $user) use ($root, $signedIn): int {
            $client = $signedIn($user);
            $client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => $this->liveProps($root)], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            return $client->getResponse()->getStatusCode();
        };

        expect($replay(new User('ada@example.com', ['ROLE_ADMIN'])))->toBe(200)
            ->and($replay(new User('bob@example.com')))->toBe(403);
    });

    it('refuses to render without the class of the page embedding it', function (): void {
        expect(fn() => $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id])->render())
            ->toThrow(LogicException::class, 'carries no page class');
    });

    it("answers for its page's panel on a live request", function (): void {
        $minted = $this->liveProps($this->visit("/relations/gardens/{$this->garden->id}/edit")->filter(Selectors::relationManager(SeedlingsRelationManager::class)));
        $linked = $this->createLiveComponent(LinkedSeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'nested'])->render()->crawler();

        expect($minted['panelId'] ?? null)->toBe('relations')
            ->and($linked->filter(TablesSelectors::row((string) $this->kale->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' a')->attr('href'))->toBe("http://localhost/nested/gardens/{$this->garden->id}/garden-seedlings/{$this->kale->id}/edit");
    });

    it('scopes its render hooks to its own class and the class of the page embedding it', function (): void {
        $manager = $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->component();

        expect($manager->getRenderHookScopes())->toBe([SeedlingsRelationManager::class, EditGarden::class]);
    });

    it("keeps a relation manager's state across re-renders of a decorated edit page", function (): void {
        $this::bootKernel(['environment' => 'decorated_components']);
        $client = $this::getContainer()->get('test.client');
        $client->catchExceptions(false);

        $page = $this->visit("/relations/gardens/{$this->garden->id}/edit", client: $client);
        $manager = $page->filter(Selectors::relationManager(SeedlingsRelationManager::class));
        $children = [(string) $manager->attr('id') => ['fingerprint' => $manager->attr('data-live-fingerprint-value') ?? '', 'tag' => $manager->nodeName()]];

        $client->request('POST', "/relations/gardens/{$this->garden->id}/edit/_live/" . str_replace('\\', ':', EditGarden::class), ['data' => json_encode(['props' => $this->renderedLiveProps($page), 'updated' => new stdClass(), 'children' => $children], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);
        $rerendered = $client->getCrawler();

        expect($page)->toContainElement(Selectors::PAGE . '[data-live-name-value="' . str_replace('\\', ':', EditGarden::class) . '"] ' . Selectors::PAGE_HEADING, 'Decorated garden')
            ->and($manager)->toContainElement(TablesSelectors::HEADER . ' h2', 'Decorated seedlings')
            ->and($rerendered)->toContainElement(Selectors::PAGE_HEADING, 'Decorated garden')
            ->and($rerendered->filter('[id="' . $manager->attr('id') . '"][data-live-preserve]'))->toHaveCount(1)
            ->and($rerendered->filter(Selectors::relationManager(SeedlingsRelationManager::class)))->toHaveCount(0);
    });
});

describe("its access check before a live request's onUpdated hooks", function (): void {
    beforeEach(function (): void {
        $this->update = function (string $manager, array $updated, bool $sealed): KernelBrowser {
            $client = $this::getContainer()->get('test.client');
            expect($client)->toBeInstanceOf(KernelBrowser::class);
            // Signed in, so a refusal is the gate's 403 rather than a guest's meeting with the firewall.
            $client->loginUser(new User('ada@example.com'));

            $root = $this->createLiveComponent($manager, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->render()->crawler()->filter(Selectors::relationManager($manager));
            $props = $this->liveProps($root);

            if ($sealed) {
                $garden = $this->entityManager()->find(Garden::class, $this->garden->id);
                $garden->name = 'Sealed';
                $this->entityManager()->flush();
            }

            $client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => $props, 'updated' => $updated], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            return $client;
        };
    });

    it('refuses a live request before its own onUpdated hook runs once its canViewForRecord() turned false, whichever prop the check reads hydrates last', function (string $manager, string $last): void {
        $order = array_map(static fn(LivePropMetadata $prop): string => $prop->getName(), [...$this::getContainer()->get('ux.live_component.metadata_factory')->getMetadata(str_replace('\\', ':', $manager))->getAllLivePropsMetadata(null)]);
        $client = ($this->update)($manager, ['note' => 'Weeded'], sealed: true);

        expect(array_values(array_intersect($order, ['ownerRecord', 'pageClass', 'panelId']))[2])->toBe($last)
            ->and($client->getResponse()->getStatusCode())->toBe(403)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->not->toContain('updatedNote');
    })->with([
        'the panel' => [SealableNotesRelationManager::class, 'panelId'],
        'the page class' => [PageClassLastSealableNotesRelationManager::class, 'pageClass'],
        'the owner record' => [OwnerRecordLastSealableNotesRelationManager::class, 'ownerRecord'],
    ]);

    it('runs its own onUpdated hook on a live request while its canViewForRecord() holds', function (): void {
        $client = ($this->update)(SealableNotesRelationManager::class, ['note' => 'Weeded'], sealed: false);

        expect($client->getResponse()->getStatusCode())->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toContain('updatedNote');
    });

    it("remembers a chosen page size through its table's onUpdated hook only while its canViewForRecord() holds", function (bool $sealed, int $status, bool $remembered): void {
        $key = 'sylament.tables.' . hash('sha256', SealableNotesRelationManager::class) . '.per_page';
        $client = ($this->update)(SealableNotesRelationManager::class, ['tableRecordsPerPage' => '25'], $sealed);

        expect($client->getResponse()->getStatusCode())->toBe($status)
            ->and($client->getRequest()->getSession()->has($key))->toBe($remembered);
    })->with([
        'denied' => [true, 403, false],
        'allowed' => [false, 200, true],
    ]);
});

describe('its gate on its related records and its owner', function (): void {
    beforeEach(function (): void {
        $this->editor = new User('ada', ['ROLE_EDITOR']);

        $this->logbook = new Logbook('Ship', owner: 'ada');
        $this->atlas = new Atlas('World', owner: 'ada');
        $this->dossier = new Dossier('Draft', owner: 'ada');
        $this->margin = new Folio('Margin', owner: 'ada');
        $this->margin->logbook = $this->logbook;
        $this->seed($this->logbook, $this->atlas, $this->dossier, $this->margin);

        // One client per user, so a user's later requests reboot the kernel and a fixture service read after one is that request's.
        $this->clients = [];
        $this->signedIn = function (User $user): KernelBrowser {
            $key = $user->getUserIdentifier() . ' ' . implode(' ', $user->getRoles());

            if (! isset($this->clients[$key])) {
                $this->clients[$key] = $this::getContainer()->get('test.client');
                $this->clients[$key]->loginUser($user);
            }

            return $this->clients[$key];
        };
        $this->manager = fn(string $uri, string $manager, User $user): Crawler => $this->visit("/manager-desk/{$uri}", client: ($this->signedIn)($user))->filter(Selectors::relationManager($manager));
        // A guest replays through a client of its own that never signs in.
        $this->replay = function (Crawler $root, ?User $user, array $updated = [], ?array $props = null): int {
            $client = ($user instanceof User) ? ($this->signedIn)($user) : $this::getContainer()->get('test.client');
            $client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => $props ?? $this->liveProps($root), 'updated' => $updated], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            return $client->getResponse()->getStatusCode();
        };
        // Sends one of the manager's live actions on a live request, as its trigger would, and answers the markup it renders.
        $this->act = function (Crawler $root, User $user, string $action, array $data): Crawler {
            $client = ($this->signedIn)($user);
            $client->request('POST', $root->attr('data-live-url-value') . "/{$action}", ['data' => json_encode(['props' => $this->liveProps($root), ...$data], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            expect($client->getResponse()->getStatusCode())->toBe(200);

            return new Crawler((string) $client->getResponse()->getContent());
        };
        $this->handTo = function (Dossier $dossier, string $owner): void {
            $this->entityManager()->find(Dossier::class, $dossier->id)->owner = $owner;
            $this->entityManager()->flush();
        };
    });

    it("hides and refuses a manager without the related class's viewAny", function (string $manager, string $key): void {
        $clerk = new User('ada');
        $root = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation={$key}", $manager, $this->editor);

        expect($root)->toHaveCount(1)
            ->and(($this->manager)("logbooks/{$this->logbook->id}/edit?relation={$key}", $manager, $clerk))->toHaveCount(0)
            ->and(($this->replay)($root, $this->editor))->toBe(200)
            ->and(($this->replay)($root, $clerk))->toBe(403);
    })->with([
        'on the related class' => [FoliosRelationManager::class, 'folios'],
        'through its related resource' => [SealingFoliosRelationManager::class, 'sealing'],
    ]);

    it('hides a manager whose own canViewAny() override refuses, though the voters allow its related class', function (): void {
        expect(($this->manager)("logbooks/{$this->logbook->id}/edit?relation=folios", FoliosRelationManager::class, $this->editor))->toHaveCount(1)
            ->and(($this->manager)("logbooks/{$this->logbook->id}/edit?relation=closed", ClosedFoliosRelationManager::class, $this->editor))->toHaveCount(0);
    });

    it('shows a manager whose related resource admits a user the voters refuse its related class', function (): void {
        $clerk = new User('ada');
        $root = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=forwarded", ForwardedFoliosRelationManager::class, $clerk);

        expect($root)->toContainElement(TablesSelectors::row((string) $this->margin->id), 'Margin')
            ->and(($this->replay)($root, $clerk))->toBe(200);
    });

    it('shows a manager that skips authorization to a user its related resource refuses', function (): void {
        $clerk = new User('ada');
        $root = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=unguarded", UnguardedFoliosRelationManager::class, $clerk);

        expect($root)->toContainElement(TablesSelectors::row((string) $this->margin->id), 'Margin')
            ->and(($this->replay)($root, $clerk))->toBe(200);
    });

    it('answers a guest through the firewall and a signed-in user 403', function (): void {
        $root = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=folios", FoliosRelationManager::class, $this->editor);

        expect(($this->replay)($root, null))->toBe(401)
            ->and(($this->replay)($root, new User('ada')))->toBe(403);
    });

    it('refuses a non-owner a manager whose canViewForRecord() override admits everyone', function (): void {
        $root = ($this->manager)("atlases/{$this->atlas->id}/edit?relation=overriding", OverridingFoliosRelationManager::class, new User('ada'));

        expect($root)->toHaveCount(1)
            ->and(($this->replay)($root, new User('ada')))->toBe(200)
            ->and(($this->replay)($root, new User('bob')))->toBe(403);
    });

    it('refuses a manager on an edit page whose user lost update on the owner', function (): void {
        $auditor = new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']);
        $root = ($this->manager)("dossiers/{$this->dossier->id}/edit", FoliosRelationManager::class, $auditor);

        $allowed = ($this->replay)($root, $auditor, ['note' => 'Filed']);
        $allowedHooks = $this::getContainer()->get(HookLog::class)->hooks;

        ($this->handTo)($this->dossier, 'bob');
        $refused = ($this->replay)($root, $auditor, ['note' => 'Filed']);

        expect($allowed)->toBe(200)
            ->and($allowedHooks)->toContain('updatedNote')
            ->and($refused)->toBe(403)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->not->toContain('updatedNote');
    });

    it("refuses a manager whose owner's resource refuses viewAny", function (): void {
        $root = ($this->manager)("dossiers/{$this->dossier->id}/edit?relation=unguarded", UnguardedFoliosRelationManager::class, new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']));

        expect(($this->replay)($root, new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR'])))->toBe(200)
            ->and(($this->replay)($root, new User('ada', ['ROLE_AUDITOR'])))->toBe(403);
    });

    it("refuses a manager to a non-owner of an owner whose voter denies one rung of the ladder and abstains on the other", function (string $uri, string $owner): void {
        $root = ($this->manager)(sprintf($uri, $this->{$owner}->id), FoliosRelationManager::class, $this->editor);

        expect(($this->replay)($root, $this->editor))->toBe(200)
            ->and(($this->replay)($root, new User('bob', ['ROLE_EDITOR'])))->toBe(403);
    })->with([
        'a voter answering update alone, on an owner with an edit page alone' => ['logbooks/%d/edit', 'logbook'],
        'a voter answering update alone, on an owner with a view page too' => ['viewed-logbooks/%d/edit', 'logbook'],
        'a voter answering view alone' => ['atlases/%d/edit', 'atlas'],
    ]);

    it("lets strict's throw through the owner checks the tabs ask, rather than answering false as for a refusal", function (): void {
        $request = new Request(attributes: ['_sylament_panel' => 'strict-authorization-desk']);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this::getContainer()->get('request_stack')->push($request);
        $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->editor, 'main', $this->editor->getRoles()));

        $manager = $this::getContainer()->get(RelationManagerResolver::class)->get(OverridingFoliosRelationManager::class);

        expect(fn(): bool => $manager->canAccessOwnerRecord($this->atlas, EditAtlas::class, []))
            ->toThrow(LogicException::class, 'Strict authorization mode is enabled, but no voter answered the ability [viewAny] on [' . Atlas::class . ']');
    });

    it('refuses a manager under a nested owner whose ancestor fails the ladder', function (): void {
        $pantry = new Larder('Pantry');
        $pantry->addBin($bin = new LarderBin('B1'));
        $bin->addNote($note = new LarderBinNote('Use first'));
        $this->seed($pantry);

        $root = ($this->manager)("larders/{$pantry->id}/bins/B1/edit", BinNotesRelationManager::class, $this->editor);
        $allowed = ($this->replay)($root, $this->editor);

        $this->entityManager()->find(Larder::class, $pantry->id)->name = SealableLarderResource::SEALED;
        $this->entityManager()->flush();

        expect($root)->toContainElement(TablesSelectors::row((string) $note->id), 'Use first')
            ->and($allowed)->toBe(200)
            ->and(($this->replay)($root, $this->editor))->toBe(403);
    });

    it('refuses a snapshot that lacks the parent chain', function (): void {
        $auditor = new User('ada', ['ROLE_EDITOR', 'ROLE_AUDITOR']);
        $props = $this->liveProps($root = ($this->manager)("dossiers/{$this->dossier->id}/edit", FoliosRelationManager::class, $auditor));
        unset($props['parentRecords'], $props['@checksum']);
        // UX's checksum, as a snapshot signed before the manager carried the chain holds it.
        $props['@checksum'] = base64_encode(hash_hmac('sha256', FoliosRelationManager::getComponentName() . "\0props\0" . json_encode($props, JSON_THROW_ON_ERROR), (string) $this::getContainer()->getParameter('kernel.secret'), true));

        $allowed = ($this->replay)($root, $auditor, props: $props);
        ($this->handTo)($this->dossier, 'bob');

        expect($allowed)->toBe(200)
            ->and(($this->replay)($root, $auditor, props: $props))->toBe(403);
    });

    it("maps the manager's prebuilt table actions to their abilities", function (): void {
        $manager = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=guarded", GuardedFoliosRelationManager::class, $this->editor);

        expect($manager)->toContainElement(TablesSelectors::row((string) $this->margin->id), 'Margin')
            ->and($manager->filter(TablesSelectors::row((string) $this->margin->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' button'))->toHaveCount(0)
            ->and($manager->filter(TablesSelectors::RECORD_CHECKBOX))->toHaveCount(0)
            ->and($manager)->toContainButtons(TablesSelectors::HEADER_ACTIONS . ' button', ['New folio']);
    });

    it('deletes the selected rows of a table bulk delete that authorizes them one by one', function (): void {
        $root = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=folios", FoliosRelationManager::class, $this->editor);

        $mounted = ($this->act)($root, $this->editor, 'mountAction', ['updated' => ['selectedTableRecords' => [(string) $this->margin->id]], 'args' => ['name' => 'delete', 'context' => ['table' => true, 'bulk' => true]]]);
        ($this->act)($mounted->filter(Selectors::relationManager(FoliosRelationManager::class)), $this->editor, 'callMountedAction', []);

        expect($this->entityManager()->getRepository(Folio::class)->findBy(['title' => 'Margin']))->toBe([]);
    });

    it('asks nothing of a prebuilt action outside its table that holds no record, save a create', function (): void {
        $clerk = new User('ada');
        $guarded = ($this->manager)("logbooks/{$this->logbook->id}/edit?relation=guarded", GuardedFoliosRelationManager::class, $this->editor);
        $overriding = ($this->manager)("atlases/{$this->atlas->id}/edit?relation=overriding", OverridingFoliosRelationManager::class, $clerk);

        expect(($this->act)($guarded, $this->editor, 'mountAction', ['args' => ['name' => 'discard']])->filter(SupportSelectors::OPEN_MODAL))->toHaveCount(1)
            ->and(($this->act)($overriding, $this->editor, 'mountAction', ['args' => ['name' => 'jot']])->filter(SupportSelectors::OPEN_MODAL))->toHaveCount(1)
            ->and(($this->act)($overriding, $clerk, 'mountAction', ['args' => ['name' => 'jot']])->filter(SupportSelectors::OPEN_MODAL))->toHaveCount(0);
    });

    it("refuses a delete nested in a row edit's modal to a user denied delete on that row, and deletes that row for one granted it, whatever row the nested frame names", function (): void {
        // The shreddable folio voter grants update on a folio titled "Shreddable" to ROLE_EDITOR and delete on it to
        // ROLE_SHREDDER, and answers nothing on the margin, which the manager allows by default.
        $shreddable = new Folio(ShreddableFolioVoter::SHREDDABLE, owner: 'ada');
        $shreddable->logbook = $this->entityManager()->find(Logbook::class, $this->logbook->id);
        $this->seed($shreddable);
        $shredder = new User('ada', ['ROLE_EDITOR', 'ROLE_SHREDDER']);

        // Mounts the row's edit, then the delete in its modal's footer under a frame naming the margin's row, and calls
        // the top of the stack; answers the edit's markup and the stack the nested mount left.
        $deleteInEdit = function (User $user) use ($shreddable): array {
            $manager = fn(Crawler $response): Crawler => $response->filter(Selectors::relationManager(ShreddableFoliosRelationManager::class));
            $root = ($this->manager)("unguarded-logbooks/{$this->logbook->id}/edit", ShreddableFoliosRelationManager::class, $user);
            $edit = ($this->act)($root, $user, 'mountAction', ['args' => ['name' => 'edit', 'context' => ['table' => true, 'recordKey' => (string) $shreddable->id]]]);
            $nested = ($this->act)($manager($edit), $user, 'mountAction', ['args' => ['name' => 'delete', 'context' => ['table' => true, 'recordKey' => (string) $this->margin->id]]]);
            ($this->act)($manager($nested), $user, 'callMountedAction', []);

            return [$edit, array_column($this->liveProps($manager($nested))['mountedActions'], 'name')];
        };
        $titles = fn(): array => array_map(static fn(Folio $folio): string => $folio->title, $this->entityManager()->getRepository(Folio::class)->findBy([], ['id' => 'ASC']));

        [$refusedEdit, $refusedStack] = $deleteInEdit($this->editor);
        $refusedTitles = $titles();
        [$allowedEdit, $allowedStack] = $deleteInEdit($shredder);

        expect($refusedEdit)->toContainButtons(SupportSelectors::MODAL_FOOTER_ACTIONS, ['Save changes', 'Cancel'])
            ->and($refusedStack)->toBe(['edit'])
            ->and($refusedTitles)->toBe(['Margin', ShreddableFolioVoter::SHREDDABLE])
            ->and($allowedEdit)->toContainButtons(SupportSelectors::MODAL_FOOTER_ACTIONS, ['Save changes', 'trash-20-solidDelete', 'Cancel'])
            ->and($allowedStack)->toBe(['edit', 'delete'])
            ->and($titles())->toBe(['Margin']);
    });

    it('refuses a delete outside its table to a user denied delete on the folio its arguments name, at the mount and at the call, and deletes that folio for one granted it', function (): void {
        // The shreddable folio voter grants delete on a folio titled "Shreddable" to ROLE_SHREDDER alone, and answers
        // nothing on the margin, which the manager allows by default.
        $shreddable = new Folio(ShreddableFolioVoter::SHREDDABLE, owner: 'ada');
        $shreddable->logbook = $this->entityManager()->find(Logbook::class, $this->logbook->id);
        $this->seed($shreddable);
        $shredder = new User('ada', ['ROLE_EDITOR', 'ROLE_SHREDDER']);

        // Mounts the manager's delete outside its table on the folio one argument names, then calls it with the
        // arguments naming another; answers the stack the mount left.
        $shred = function (User $user, Folio $mounted, Folio $called): array {
            $manager = fn(Crawler $response): Crawler => $response->filter(Selectors::relationManager(ShreddableFoliosRelationManager::class));
            $root = ($this->manager)("unguarded-logbooks/{$this->logbook->id}/edit", ShreddableFoliosRelationManager::class, $user);
            $mount = ($this->act)($root, $user, 'mountAction', ['args' => ['name' => 'shred', 'arguments' => ['folio' => (string) $mounted->id]]]);
            ($this->act)($manager($mount), $user, 'callMountedAction', ['args' => ['arguments' => ['folio' => (string) $called->id]]]);

            return array_column($this->liveProps($manager($mount))['mountedActions'], 'name');
        };
        $titles = fn(): array => array_map(static fn(Folio $folio): string => $folio->title, $this->entityManager()->getRepository(Folio::class)->findBy([], ['id' => 'ASC']));

        $refusedStack = $shred($this->editor, $shreddable, $shreddable);
        $refusedTitles = $titles();
        $forgedStack = $shred($this->editor, $this->margin, $shreddable);
        $forgedTitles = $titles();
        $allowedStack = $shred($shredder, $shreddable, $shreddable);

        expect($refusedStack)->toBe([])
            ->and($refusedTitles)->toBe(['Margin', ShreddableFolioVoter::SHREDDABLE])
            ->and($forgedStack)->toBe(['shred'])
            ->and($forgedTitles)->toBe(['Margin', ShreddableFolioVoter::SHREDDABLE])
            ->and($allowedStack)->toBe(['shred'])
            ->and($titles())->toBe(['Margin']);
    });
});

it('lists the related records of an owner another manager maps', function (): void {
    $observatory = new Observatory('Kitt Peak');
    $observatory->addTelescope($telescope = new Telescope('Hale'));
    $this->seed($observatory);

    expect($this->createLiveComponent(TelescopesRelationManager::class, ['ownerRecord' => (string) $observatory->id, 'pageClass' => EditObservatory::class])->render()->crawler())
        ->toContainElement(TablesSelectors::row((string) $telescope->id), 'Hale');
});

describe('on a nested owner page', function (): void {
    beforeEach(function (): void {
        $this->pantry = new Larder('Pantry');
        $this->cellar = new Larder('Cellar');
        $this->pantry->addBin($bin = new LarderBin('B1'));
        $bin->addNote($this->note = new LarderBinNote('Use first'));
        $this->seed($this->pantry, $this->cellar);

        $this->client = $this::getContainer()->get('test.client');
        $this->binNotes = fn(): Crawler => $this->visit("/gate-instances/larders/{$this->pantry->id}/bins/B1/edit", client: $this->client)->filter(Selectors::relationManager(BinNotesRelationManager::class));
        $this->replay = function (Crawler $root): int {
            $this->client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => $this->liveProps($root)], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            return $this->client->getResponse()->getStatusCode();
        };
    });

    it('resolves a nested owner within its parent', function (): void {
        $root = ($this->binNotes)();

        expect($this->liveProps($root)['parentRecords'] ?? null)->toBe(['larder' => (string) $this->pantry->id])
            ->and(($this->replay)($root))->toBe(200)
            ->and($this->client->getCrawler())->toContainElement(TablesSelectors::row((string) $this->note->id), 'Use first');
    });

    it('refuses an owner outside its parent', function (): void {
        $root = ($this->binNotes)();

        $bin = $this->entityManager()->find(LarderBin::class, 'B1');
        $bin->larder = $this->entityManager()->find(Larder::class, $this->cellar->id);
        $this->entityManager()->flush();

        expect(($this->replay)($root))->toBe(404);
    });

    it('refuses a nested owner without its parent chain', function (): void {
        expect(fn() => $this->createLiveComponent(BinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditStoreroomBin::class, 'parentRecords' => [], 'panelId' => 'gate-instances'])->render())
            ->toThrow(NotFoundHttpException::class, 'Parent record [?] not found');
    });

    it('waits for the parent chain before its check', function (): void {
        $order = array_map(static fn(LivePropMetadata $prop): string => $prop->getName(), [...$this::getContainer()->get('ux.live_component.metadata_factory')->getMetadata(ParentRecordsLastBinNotesRelationManager::getComponentName())->getAllLivePropsMetadata(null)]);
        $tester = $this->createLiveComponent(ParentRecordsLastBinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditStoreroomBin::class, 'panelId' => 'gate-instances']);

        expect(array_values(array_intersect($order, ['ownerRecord', 'pageClass', 'panelId', 'parentRecords'])))->toBe(['panelId', 'pageClass', 'ownerRecord', 'parentRecords'])
            ->and($tester->refresh()->render()->crawler())->toContainElement(TablesSelectors::row((string) $this->note->id), 'Use first');
    });
});

describe('its URL', function (): void {
    beforeEach(function (): void {
        $garden = $this->entityManager()->find(Garden::class, $this->garden->id);
        $this->seed(...array_map(static function (int $number) use ($garden): Seedling {
            $seedling = new Seedling("Bean {$number}");
            $seedling->garden = $garden;

            return $seedling;
        }, range(1, 9)));
        $this->rows = static fn(Crawler $page): int => $page->filter(Selectors::relationManager(SeedlingsRelationManager::class) . ' ' . TablesSelectors::ROW)->count();
    });

    it('maps its page to the query string under its identifier', function (): void {
        $manager = $this->visit("/relations/gardens/{$this->garden->id}/edit")->filter(Selectors::relationManager(SeedlingsRelationManager::class));

        expect(json_decode((string) $manager->attr('data-live-query-mapping-value'), true))->toBe(['tablePage' => ['name' => 'seedlingsRelationManagerPage']]);
    });

    it('opens on the page its URL names', function (): void {
        $first = $this->visit("/relations/gardens/{$this->garden->id}/edit");
        $second = $this->visit("/relations/gardens/{$this->garden->id}/edit?seedlingsRelationManagerPage=2");

        expect(($this->rows)($first))->toBe(10)
            ->and(($this->rows)($second))->toBe(1);
    });

    it('opens on the page of the browser URL when the page shows it on a tab switch, and on the first for a page that is no number', function (string $page, int $rows): void {
        $client = $this::getContainer()->get('test.client');
        $client->setServerParameter('HTTP_X_LIVE_URL', "/relations/gardens/{$this->garden->id}/edit?relation=seedlings&seedlingsRelationManagerPage={$page}");

        $tester = $this->createLiveComponent(EditGarden::class, ['record' => $this->garden->id, 'panelId' => 'relations'], client: $client)
            ->set('activeRelationManager', 'plants');
        $tester->render();

        expect(($this->rows)($tester->set('activeRelationManager', 'seedlings')->render()->crawler()))->toBe($rows);
    })->with([
        'a page' => ['2', 1],
        'no number' => ['2x', 10],
    ]);
});

describe('its actions', function (): void {
    it('opens an edit modal over its own form inside its root, and saves through it', function (): void {
        $tester = ($this->seedlings)()->mountAction(TestAction::make('edit')->table($this->kale));

        expect($tester->render()->crawler())->toContainElement(Selectors::RELATION_MANAGER . ' ' . SupportSelectors::MODAL_HEADING, 'Edit Kale');

        $tester->assertSchemaStateSet(['name' => 'Kale'])
            ->fillForm(['name' => 'Kohlrabi'])
            ->callMountedAction()
            ->assertActionNotMounted();

        expect($this->reload($this->kale)->name)->toBe('Kohlrabi');
    });

    it('views a record in its own form with the field disabled', function (): void {
        $modal = ($this->seedlings)()->mountAction(TestAction::make('view')->table($this->kale))->render()->crawler()->filter(SupportSelectors::OPEN_MODAL . ' ' . SupportSelectors::INPUT);

        expect($modal->attr('value'))->toBe('Kale')
            ->and($modal->attr('disabled'))->not->toBeNull();
    });

    it("views a record through its related resource's infolist over its form", function (): void {
        $tester = $this->createLiveComponent(LinkedSeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'nested'])->mountAction(TestAction::make('view')->table($this->kale));

        $modal = $tester->render()->crawler()->filter(SupportSelectors::OPEN_MODAL);

        expect($modal->filter(SupportSelectors::INPUT)->attr('value'))->toBe('Kale')
            ->and($modal->text())->toContain(GardenSeedlingResource::VIEW_NOTE);
    });

    it('deletes a row and stays where it is', function (): void {
        ($this->seedlings)()
            ->callAction(TestAction::make('delete')->table($this->kale))
            ->assertNoRedirect()
            ->assertCanSeeTableRecords([$this->leek])
            ->assertCanNotSeeTableRecords([$this->kale]);

        expect($this->entityManager()->getRepository(Seedling::class)->findBy(['name' => 'Kale']))->toBe([]);
    });

    it("deletes a row through a delete in its edit modal's footer that leaves the edit open, answering every request", function (): void {
        // No voter answers delete on a folio not titled "Shreddable", so the manager allows it by default.
        $logbook = new Logbook('Ship', owner: 'ada');
        $margin = new Folio('Margin', owner: 'ada');
        $margin->logbook = $logbook;
        $this->seed($logbook, $margin);

        $client = $this::getContainer()->get('test.client');
        expect($client)->toBeInstanceOf(KernelBrowser::class);
        $client->loginUser(new User('ada', ['ROLE_EDITOR']));
        $root = $this->visit("/manager-desk/unguarded-logbooks/{$logbook->id}/edit", client: $client)->filter(Selectors::relationManager(ShreddableFoliosRelationManager::class));

        // Mounts the row's retitle, then the delete in its modal's footer, and calls it, each on a live request.
        $statuses = [];

        foreach ([['mountAction', ['name' => 'retitle', 'context' => ['table' => true, 'recordKey' => (string) $margin->id]]], ['mountAction', ['name' => 'delete']], ['callMountedAction', []]] as [$action, $args]) {
            $client->request('POST', $root->attr('data-live-url-value') . "/{$action}", ['data' => json_encode(['props' => $this->liveProps($root), 'args' => $args], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            $statuses[] = $client->getResponse()->getStatusCode();

            if ($client->getResponse()->getStatusCode() !== 200) {
                break;
            }

            $root = new Crawler((string) $client->getResponse()->getContent())->filter(Selectors::relationManager(ShreddableFoliosRelationManager::class));
        }

        expect($statuses)->toBe([200, 200, 200])
            ->and(array_column($this->liveProps($root)['mountedActions'], 'name'))->toBe(['retitle'])
            ->and($this->entityManager()->getRepository(Folio::class)->findBy(['title' => 'Margin']))->toBe([]);
    });

    it('joins what a create action outside its table makes to the owner, passes a bare form helper after it, and answers no relationship for another action', function (): void {
        $tester = ($this->seedlings)()->callAction('sow', data: ['name' => 'Chard']);

        expect($tester->assertHasNoFormErrors())->toBe($tester)
            ->and($this->entityManager()->getRepository(Seedling::class)->findOneBy(['name' => 'Chard'])->garden->id)->toBe($this->garden->id)
            ->and($tester->component()->getDefaultActionRelationship(EditAction::make()))->toBeNull();
    });
});

describe('its tabs and its title', function (): void {
    it('builds its tabs on the page from the properties it was mounted with and its owner, and opens on the first, scoped by it', function (): void {
        $garden = $this->entityManager()->find(Garden::class, $this->garden->id);
        $plants = array_map(static fn(string $name): Plant => new Plant($name), ['Basil', 'Bay', 'Mint']);
        array_walk($plants, $garden->addPlant(...));
        $this->seed($garden, ...$plants);

        $manager = $this->visit("/relations/gardens/{$garden->id}/edit?relation=plants")->filter(Selectors::relationManager(TaggedPlantsRelationManager::class));

        expect($manager)->toContainButtons(SchemasSelectors::TAB, ['Starting B', 'All of Kitchen'])
            ->toContainElement(SchemasSelectors::SELECTED_TAB, 'Starting B')
            ->and($manager->filter(TablesSelectors::columnCells('name'))->each(static fn(Crawler $cell): string => $cell->text()))->toBe(['Basil', 'Bay']);
    });

    it('is titled by its title, else by its relationship name split into title-cased words', function (): void {
        $raisedBeds = new class extends RelationManager {
            protected static string $relationship = 'raisedBeds';
        };

        expect($this->createLiveComponent(TaggedPlantsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->render()->crawler())
            ->toContainElement(TablesSelectors::HEADER . ' h2', 'Planted')
            ->and($raisedBeds::getTitle($this->garden, EditGarden::class))->toBe('Raised Beds');
    });

    it('is titled by its relationship title before its relationship name, and by its title before either', function (): void {
        $sprouts = new class extends RelationManager {
            protected static string $relationship = 'seedlings';

            protected static ?string $relationshipTitle = 'Sprout list';
        };
        $named = new class extends RelationManager {
            protected static string $relationship = 'seedlings';

            protected static ?string $title = 'Planted out';

            protected static ?string $relationshipTitle = 'Sprout list';
        };

        expect($sprouts::getTitle($this->garden, EditGarden::class))->toBe('Sprout list')
            ->and($sprouts::getTabComponent($this->garden, EditGarden::class)->getLabel())->toBe('Sprout list')
            ->and($named::getTitle($this->garden, EditGarden::class))->toBe('Planted out');
    });

    it("shows its title, icon and badge on the page's tab, the badge colored and titled", function (): void {
        $page = $this->visit("/relations/gardens/{$this->garden->id}/edit");

        expect($page)->toContainElement(Selectors::relationManagerTab('seedlings'), 'Seedlingscheck-circle Sown')
            ->toContainElement(Selectors::relationManagerTab('seedlings') . ' ' . SupportSelectors::BADGE . SupportSelectors::color('success') . '[title="Sown this season"]', 'Sown');
    });
});

it('keeps the resource registry accessor internal', function (): void {
    $doc = new ReflectionMethod(RelationManager::class, 'getResourceRegistry')->getDocComment();

    expect($doc)->toBeString()->toContain('@internal');
});

describe('the schemas a client can name', function (): void {
    it('runs no action of a form or infolist only its modals show, and mounts nothing', function (string $schemaComponent, string $action): void {
        $tester = $this->createLiveComponent(ProbedSeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->call('mountAction', ['name' => $action, 'context' => ['schemaComponent' => $schemaComponent]]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($tester->component()->mountedActions)->toBe([]);
    })->with('unshown schema actions');

    it('runs no exposed method of a form or infolist only its modals show', function (string $componentKey): void {
        $this->createLiveComponent(ProbedSeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->call('callSchemaComponentMethod', ['componentKey' => $componentKey, 'method' => 'greet', 'arguments' => ['name' => 'Ada']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with('unshown schema fields');

    it('runs the same action and exposed method inside its open create modal', function (): void {
        $tester = $this->createLiveComponent(ProbedSeedlingsRelationManager::class, ['ownerRecord' => (string) $this->garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'])->call('mountAction', ['name' => 'create', 'context' => ['table' => true]]);
        $tester->call('callSchemaComponentMethod', ['componentKey' => 'mountedActionSchema0.probe', 'method' => 'greet', 'arguments' => ['name' => 'Ada']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['greet: Ada']);

        $tester->call('mountAction', ['name' => 'publish', 'context' => ['schemaComponent' => 'mountedActionSchema0.buttons']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['publish']);
    });
});
