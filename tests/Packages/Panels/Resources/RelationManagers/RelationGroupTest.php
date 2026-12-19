<?php

declare(strict_types=1);

use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Support\DependencyInjection\StaticInstanceRegistry;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\OverridingFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\GateInstances\StaffRowsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\HiddenRowsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\TaggedPlantsRelationManager;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it('is built through the container, so a closure it evaluates takes a service', function (): void {
    expect(RelationGroup::make(static fn(StaticInstanceRegistry $registry): string => $registry::class)->getLabel())->toBe(StaticInstanceRegistry::class);
});

it('evaluates a closure list of managers, and keeps those the record may see, under their keys, once it knows the owner and the page', function (): void {
    $configured = TaggedPlantsRelationManager::make(['tag' => 'B']);
    $group = RelationGroup::make('Beds', static fn(): array => ['seedlings' => SeedlingsRelationManager::class, 'rows' => HiddenRowsRelationManager::class, 'plants' => $configured]);

    expect($group->getManagers())->toBe(['seedlings' => SeedlingsRelationManager::class, 'rows' => HiddenRowsRelationManager::class, 'plants' => $configured])
        ->and($group->ownerRecord(new Garden('Kitchen'))->pageClass(EditGarden::class)->getManagers())->toBe(['seedlings' => SeedlingsRelationManager::class, 'plants' => $configured]);
});

it("asks a manager's instance whether it shows for the record", function (): void {
    $this->seed($garden = new Garden('Kitchen'));
    $managers = function (User $user) use ($garden): array {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($user);

        return $this->visit("/gate-instances/gardens/{$garden->id}/edit?relation=staffBeds", client: $client)->filter(Selectors::RELATION_MANAGER)->each(static fn(Crawler $manager): ?string => $manager->attr('data-live-name-value'));
    };

    expect($managers(new User('bob@example.com')))->toBe([str_replace('\\', ':', SeedlingsRelationManager::class)])
        ->and($managers(new User('ada@example.com', ['ROLE_ADMIN'])))->toBe([str_replace('\\', ':', StaffRowsRelationManager::class), str_replace('\\', ':', SeedlingsRelationManager::class)]);
});

it("leaves every manager out under an owner whose ladder refuses the user, on an owner page whose own gate admits them, and keeps them for the owner", function (): void {
    $this->seed($atlas = new Atlas('World', owner: 'ada'));
    $managers = function (User $user) use ($atlas): array {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($user);

        return $this->visit("/manager-desk/shelved-atlases/{$atlas->id}/edit", client: $client)->filter(Selectors::RELATION_MANAGER)->each(static fn(Crawler $manager): ?string => $manager->attr('data-live-name-value'));
    };

    expect($managers(new User('ada', ['ROLE_EDITOR'])))->toBe([str_replace('\\', ':', FoliosRelationManager::class), str_replace('\\', ':', OverridingFoliosRelationManager::class)])
        ->and($managers(new User('bob', ['ROLE_EDITOR'])))->toBe([]);
});

it('refuses to filter its managers when built with new', function (): void {
    expect(fn(): array => new RelationGroup()->managers([SeedlingsRelationManager::class])->ownerRecord(new Garden('Kitchen'))->pageClass(EditGarden::class)->getManagers())
        ->toThrow(LogicException::class, 'The relation group [' . RelationGroup::class . '] was built outside the container, so it holds no relation manager resolver; build it with make() once the kernel has booted.');
});

it('hands its closures the owner, by name and by its class, and the page class', function (): void {
    $garden = new Garden('Kitchen');

    $label = RelationGroup::make(static fn(object $ownerRecord, Garden $garden, string $pageClass): string => sprintf('%s, %s, %s', $ownerRecord::class, $garden->name, $pageClass))
        ->ownerRecord($garden)
        ->pageClass(EditGarden::class)
        ->getLabel();

    expect($label)->toBe(Garden::class . ', Kitchen, ' . EditGarden::class);
});

it('takes the tab its tab() callback returns, and keeps its own when the callback returns nothing', function (): void {
    $raised = Tab::make('Raised beds');
    $given = null;

    $replaced = RelationGroup::make('Beds')->tab(static fn(Tab $tab): Tab => $raised)->getTabComponent();
    $kept = RelationGroup::make('Beds')->tab(static function (Tab $tab) use (&$given): void {
        $given = $tab;
    })->getTabComponent();

    expect($replaced)->toBe($raised)
        ->and($kept)->toBe($given);
});

it('shows its icon, label and badge on its tab, colored and titled from the badge it resolved', function (): void {
    $garden = new Garden('Kitchen');
    $kale = new Seedling('Kale');
    $kale->garden = $garden;
    $this->seed($garden, $kale);

    $page = $this->visit("/relations/gardens/{$garden->id}/edit");

    expect($page)->toContainElement(Selectors::relationManagerTab('beds'), 'rectangle-stackBeds 1')
        ->toContainElement(Selectors::relationManagerTab('beds') . ' ' . SupportSelectors::BADGE . SupportSelectors::color('warning') . '[title="1 sown"]', '1');
});
