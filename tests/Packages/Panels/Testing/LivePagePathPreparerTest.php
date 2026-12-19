<?php

declare(strict_types=1);

use Sylament\Panels\Twig\Components\GlobalSearch;
use Sylament\Panels\Twig\Components\SimpleUserMenu;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Greenhouse;
use Sylament\Tests\Fixtures\Entity\GreenhouseVent;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderBinNote;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\GatedDesk\BinNotesRelationManager;
use Sylament\Tests\Fixtures\Panels\GatedDesk\LedgerPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\OpenPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\VaultPage;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGardenSeedling;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGreenhouseVent;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditLarderBin;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\LinkedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;

it('drives a page of a gated panel as a signed-in user', function (): void {
    $render = $this->createLiveComponent(LedgerPage::class, ['panelId' => 'gated-desk'])
        ->actingAs(new User('ada@example.com', ['ROLE_ADMIN']))
        ->call('ping')
        ->render();

    expect($render->crawler())->toContainElement(SchemasSelectors::TEXT, 'pinged by ada@example.com');
});

it("refuses the tester's anonymous live request on a gated panel", function (): void {
    expect(fn(): mixed => $this->createLiveComponent(LedgerPage::class, ['panelId' => 'gated-desk'])->call('ping'))
        ->toThrow(AccessDeniedException::class);
});

it('keeps each tester on its own page', function (): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $this->createLiveComponent(LedgerPage::class, ['panelId' => 'gated-desk'], client: $client)->actingAs(new User('ada@example.com', ['ROLE_ADMIN']));
    $open = $this->createLiveComponent(OpenPage::class, ['panelId' => 'gated-desk'], client: $client);

    $ledger->call('ping');
    $ledgerPath = $client->getRequest()->getPathInfo();
    $open->call('ping');

    expect($ledgerPath)->toBe('/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName() . '/ping')
        ->and($ledger->render()->crawler())->toContainElement(SchemasSelectors::TEXT, 'pinged by ada@example.com')
        ->and($client->getRequest()->getPathInfo())->toBe('/gated-desk/open-page/_live/' . OpenPage::getComponentName() . '/ping');
});

it('drives a page under the prefix the panel routes are imported with, never writing it twice', function (): void {
    $this::bootKernel(['environment' => 'prefixed_panel_routes']);
    $client = $this::getContainer()->get('test.client');

    $render = $this->createLiveComponent(LedgerPage::class, ['panelId' => 'gated-desk'], client: $client)->call('ping')->render();

    expect($client->getRequest()->getPathInfo())->toBe('/en/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName() . '/ping')
        ->and($render->crawler())->toContainElement(SchemasSelectors::TEXT, 'pinged by nobody');
});

it("posts a record page's live requests and its relation managers' under the record page's path", function (): void {
    $garden = new Garden('Kitchen');
    $this->seed($garden);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(EditGarden::class, ['record' => $garden->id, 'panelId' => 'relations'], client: $client)->refresh();
    $pagePath = $client->getRequest()->getPathInfo();
    $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => (string) $garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'relations'], client: $client)->refresh();

    expect($pagePath)->toBe("/relations/gardens/{$garden->id}/edit/_live/" . EditGarden::getComponentName())
        ->and($client->getRequest()->getPathInfo())->toBe("/relations/gardens/{$garden->id}/edit/_live/" . SeedlingsRelationManager::getComponentName());
});

it("posts a nested page's live requests under the path its parent keys fill", function (): void {
    $garden = new Garden('Kitchen');
    $kale = new Seedling('Kale');
    $kale->garden = $garden;
    $this->seed($garden, $kale);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(EditGardenSeedling::class, ['record' => $kale->id, 'parentRecords' => ['garden' => (string) $garden->id], 'panelId' => 'nested'], client: $client)->refresh();

    expect($client->getRequest()->getPathInfo())->toBe("/nested/gardens/{$garden->id}/garden-seedlings/{$kale->id}/edit/_live/" . EditGardenSeedling::getComponentName());
});

it("posts a relation manager's live requests under its nested owner page, the parent keys read off its owner record", function (): void {
    $pantry = new Larder('Pantry');
    $pantry->addBin(new LarderBin('B1'));
    $this->seed($pantry);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(BinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditLarderBin::class, 'panelId' => 'nested'], client: $client)->refresh();

    expect($client->getRequest()->getPathInfo())->toBe("/nested/stocked-larders/{$pantry->id}/larder-bins/B1/edit/_live/" . BinNotesRelationManager::getComponentName());
});

it("fills a nested owner page's parent chain", function (): void {
    $pantry = new Larder('Pantry');
    $pantry->addBin($bin = new LarderBin('B1'));
    $bin->addNote($note = new LarderBinNote('Use first'));
    $this->seed($pantry);

    $tester = $this->createLiveComponent(BinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditLarderBin::class, 'panelId' => 'nested']);

    expect($tester->component()->parentRecords)->toBe(['larder' => (string) $pantry->id])
        ->and($tester->refresh()->render()->crawler())->toContainElement(TablesSelectors::row((string) $note->id), 'Use first');
});

it('keeps the parent chain its mount data names, under which a manager whose owner sits elsewhere is not found', function (): void {
    $pantry = new Larder('Pantry');
    $pantry->addBin(new LarderBin('B1'));
    $cellar = new Larder('Cellar');
    $this->seed($pantry, $cellar);

    expect(fn(): mixed => $this->createLiveComponent(BinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditLarderBin::class, 'parentRecords' => ['larder' => (string) $cellar->id], 'panelId' => 'nested'])->render())
        ->toThrow(NotFoundHttpException::class, 'No record matching [B1]');
});

it('refuses to place a relation manager on a nested owner page its owner record leads to no parent of', function (): void {
    $this->seed(new LarderBin('B1'));

    expect(fn(): mixed => $this->createLiveComponent(BinNotesRelationManager::class, ['ownerRecord' => 'B1', 'pageClass' => EditLarderBin::class, 'panelId' => 'nested']))
        ->toThrow(LogicException::class, sprintf('the nested page [%s]', EditLarderBin::class));
});

it('posts the live sidebar’s live requests under the request it renders in', function (): void {
    $request = Request::create('/panel-live-shell/publishing-desk');
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent('SylamentPanels:LiveSidebar', client: $client)->refresh();

    expect($client->getRequest()->getPathInfo())->toBe('/panel-live-shell/publishing-desk/_live/SylamentPanels:LiveSidebar');
});

it('posts a page under the one panel that routes it when the panel its mount data resolves does not', function (): void {
    $client = $this::getContainer()->get('test.client');
    $vault = $this->createLiveComponent(VaultPage::class, client: $client)->actingAs(new User('ada@example.com', ['ROLE_ADMIN']));

    expect(fn(): mixed => $vault->call('ping'))->toThrow(AccessDeniedException::class)
        ->and($client->getRequest()->getPathInfo())->toBe('/gated-desk/vault-page/_live/' . VaultPage::getComponentName());
});

it('mounts a page it places in a panel other than the one its mount data resolves with that panel’s id', function (): void {
    $pantry = new Larder('Pantry');
    $pantry->addBin(new LarderBin('B1'));
    $this->seed($pantry);

    $crumbs = $this->createLiveComponent(EditLarderBin::class, ['record' => 'B1', 'parentRecords' => ['larder' => (string) $pantry->id]])
        ->render()
        ->crawler()
        ->filter(SupportSelectors::LINKED_BREADCRUMB)
        ->each(static fn(Crawler $crumb): string => (string) $crumb->attr('href'));

    expect($crumbs)->toContain("http://localhost/nested/stocked-larders/{$pantry->id}/bins");
});

it('mounts a relation manager it places on an owner page in another panel with that panel’s id', function (): void {
    $greenhouse = new Greenhouse(Uuid::v7());
    $vent = new GreenhouseVent($greenhouse);
    $garden = new Garden('Kitchen');
    $kale = new Seedling('Kale');
    $kale->garden = $garden;
    $kale->vent = $vent;
    $this->seed($greenhouse, $vent, $garden, $kale);

    $render = $this->createLiveComponent(LinkedSeedlingsRelationManager::class, ['ownerRecord' => (string) $greenhouse->id, 'pageClass' => EditGreenhouseVent::class])->refresh()->render();

    expect($render->crawler()->filter(TablesSelectors::row((string) $kale->id) . ' ' . TablesSelectors::RECORD_ACTIONS . ' a')->attr('href'))
        ->toBe("http://localhost/nested/gardens/{$garden->id}/garden-seedlings/{$kale->id}/edit");
});

it('mounts a page with the id of the one panel that routes it in place of the panel its mount data names', function (): void {
    $render = $this->createLiveComponent(HookedPage::class, ['panelId' => 'panel-routing'])->refresh()->render();

    expect($render->crawler())->toContainElement('p.fixture-panel-hook', 'render-hooks');
});

it('refuses to guess the page of a page several panels route and its mount data resolves to none of them', function (): void {
    expect(fn(): mixed => $this->createLiveComponent(NotesPage::class))
        ->toThrow(LogicException::class, sprintf('which page the component [%1$s] posts its live requests under: panel "admin" does not route [%1$s], and several panels do', NotesPage::class));
});

it('names the relation manager it cannot place and the owner page several panels route', function (): void {
    expect(fn(): mixed => $this->createLiveComponent(SeedlingsRelationManager::class, ['ownerRecord' => '1', 'pageClass' => EditGarden::class]))
        ->toThrow(LogicException::class, sprintf('which page the component [%s] posts its live requests under: panel "admin" does not route [%s], and several panels do', SeedlingsRelationManager::class, EditGarden::class));
});

it('posts a component no page holds under its panel’s home when no page request is on the stack', function (): void {
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search'], client: $client)->refresh();
    $searchPath = $client->getRequest()->getPathInfo();
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'search']));
    $this->createLiveComponent(GlobalSearch::class, client: $client)->refresh();

    expect($searchPath)->toBe('/search/_live/SylamentPanels:GlobalSearch')
        ->and($client->getRequest()->getPathInfo())->toBe('/search/_live/SylamentPanels:GlobalSearch');
});

it('posts the global search under its panel’s home inside a page request', function (): void {
    $request = Request::create('/search/articles');
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(GlobalSearch::class, client: $client)->refresh();

    expect($client->getRequest()->getPathInfo())->toBe('/search/_live/SylamentPanels:GlobalSearch');
});

it('posts the user menu under its panel’s home inside a page request, so the panel-wide rule refuses a user it does not admit', function (): void {
    $request = Request::create('/gated-desk/open-page');
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);
    $client = $this::getContainer()->get('test.client');
    $menu = $this->createLiveComponent(SimpleUserMenu::class, client: $client)->actingAs(new User('bob@example.com', ['ROLE_USER']));

    expect(fn(): mixed => $menu->call('mountAction', ['name' => 'ping']))->toThrow(AccessDeniedException::class)
        ->and($client->getRequest()->getPathInfo())->toStartWith('/gated-desk/_live/SylamentPanels:SimpleUserMenu')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('runs an admitted user’s menu action through the tester under its panel’s home, the menu mounted inside a page request', function (): void {
    $request = Request::create('/gated-desk/open-page');
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(SimpleUserMenu::class, client: $client)
        ->actingAs(new User('ada@example.com', ['ROLE_ADMIN']))
        ->call('mountAction', ['name' => 'ping']);

    expect($client->getRequest()->getPathInfo())->toBe('/gated-desk/_live/SylamentPanels:SimpleUserMenu/mountAction')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping']);
});
