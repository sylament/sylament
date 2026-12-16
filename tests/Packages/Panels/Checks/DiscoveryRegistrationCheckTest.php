<?php

declare(strict_types=1);

use Sylament\Panels\Checks\DiscoveryRegistrationCheck;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\DeskPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive\ShelfResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->alpha = dirname(__DIR__, 3) . '/Fixtures/src/Panels/Discovery/Alpha';
    $this->panel = fn(): Panel => Panel::make()->id('shelf')
        ->discoverResources(in: "{$this->alpha}/Resources", for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha\\Resources')
        ->discoverPages(in: $this->alpha, for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha');
    $this->check = fn(DiscoverableComponents $components, ?Panel $panel = null): array => $this::panelFindings(new DiscoveryRegistrationCheck($components), WorkerDirectory::path() . '/storage/check-discovery', panelRegistry: $this::panelRegistryOf($panel ?? ($this->panel)()));
});

it('finds nothing when the services list every class a panel discovers', function (): void {
    expect(($this->check)($this::getContainer()->get(DiscoverableComponents::class)))->toBe([]);
});

it('warns about each resource and page in a discovery directory that no service registers, naming its file and the repair', function (): void {
    $findings = ($this->check)(new DiscoverableComponents([], []));

    expect($findings)->toHaveCount(3)
        ->and(array_map(static fn($finding): Severity => $finding->severity, $findings))->toBe([Severity::Warning, Severity::Warning, Severity::Warning])
        ->and($findings[0]->message)->toContain('Archive/ShelfResource.php', ShelfResource::class, 'a resource', 'panel "shelf" discovers')
        ->and($findings[1]->message)->toContain('Resources/LedgerResource.php', LedgerResource::class)
        ->and($findings[2]->message)->toContain('Pages/DeskPage.php', 'a page')
        ->and($findings[0]->fix)->toContain('Register it as a service');
});

it('leaves out a class the panel would not list: an abstract one, one that opts out, a simple page, a resource page and a decorator', function (): void {
    $findings = ($this->check)(new DiscoverableComponents([ShelfResource::class, LedgerResource::class], [DeskPage::class]));

    expect($findings)->toBe([]);
});

it('compares a class with the services as its declaration spells it, whatever case the panel names its namespace in', function (): void {
    $panel = Panel::make()->id('lowercase')
        ->discoverResources(in: "{$this->alpha}/Resources", for: '\\sylament\\tests\\fixtures\\panels\\discovery\\alpha\\resources\\');

    expect(($this->check)(new DiscoverableComponents([ShelfResource::class, LedgerResource::class], []), $panel))->toBe([]);
});

it('finds nothing in a panel that discovers no directory, or a directory that does not exist', function (): void {
    $missing = Panel::make()->id('missing')->discoverResources(in: "{$this->alpha}/Gone", for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha\\Gone');

    expect(($this->check)(new DiscoverableComponents([], []), Panel::make()->id('plain')))->toBe([])
        ->and(($this->check)(new DiscoverableComponents([], []), $missing))->toBe([]);
});
