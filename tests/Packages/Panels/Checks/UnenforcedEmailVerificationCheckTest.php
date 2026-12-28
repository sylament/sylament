<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Checks\UnenforcedEmailVerificationCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Severity;
use Sylament\Support\Checks\SourceUnavailable;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\AskingPage;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\LobbyPage;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\MembersGardenResource;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\MembersPage;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\PublicGardenResource;
use Sylament\Tests\Fixtures\Panels\Checks\AskingGardenResource;
use Sylament\Tests\Fixtures\Panels\Checks\ListAskingGardens;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;

beforeEach(function (): void {
    $project = WorkerDirectory::path() . '/storage/check-unenforced-verification';
    $this->writeCheckProject($project);
    $this->check = fn(Panel ...$panels): array => $this::panelFindings(new UnenforcedEmailVerificationCheck($this::getContainer()->get(ResourceRegistry::class)), $project, panelRegistry: $this::panelRegistryOf(...$panels));
});

it('reports a panel without emailVerification() that has a page asking for a verified address', function (Closure $panel, string $page): void {
    $findings = ($this->check)($panel(Panel::make()->id('open')));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "open"', $page)
        ->and($findings[0]->fix)->toContain('emailVerification()');
})->with([
    'the panel setting, spread to a page' => [fn(Panel $panel): Panel => $panel->requiresEmailVerification()->pages([MembersPage::class]), MembersPage::class],
    'the panel setting, spread to a resource' => [fn(Panel $panel): Panel => $panel->requiresEmailVerification()->resources([MembersGardenResource::class]), 'ListMembersGardens'],
    'a page that alone asks' => [fn(Panel $panel): Panel => $panel->pages([LobbyPage::class, AskingPage::class]), AskingPage::class],
    'a resource that alone asks' => [fn(Panel $panel): Panel => $panel->resources([AskingGardenResource::class]), ListAskingGardens::class],
    'a profile page that alone asks' => [fn(Panel $panel): Panel => $panel->profile((new class extends EditProfile {
        public static function isEmailVerificationRequired(Panel $panel): bool
        {
            return true;
        }
    })::class), 'EditProfile'],
]);

it('words the finding for a panel that switches verification off with no prompt as well', function (): void {
    $findings = ($this->check)(Panel::make()->id('off')->emailVerification(null)->pages([MembersPage::class]));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('does not switch emailVerification() on')
        ->and($findings[0]->fix)->toContain('emailVerification(null, isRequired: false)')
        // As the fix says.
        ->and(($this->check)(Panel::make()->id('off')->emailVerification(null, isRequired: false)->pages([MembersPage::class])))->toBe([]);
});

it('stays silent once the panel verifies emails, and on a panel whose pages do not ask', function (): void {
    expect(($this->check)(Panel::make()->id('verifying')->emailVerification()->pages([AskingPage::class, MembersPage::class])->resources([AskingGardenResource::class])))->toBe([])
        ->and(($this->check)(Panel::make()->id('open')->pages([LobbyPage::class, MembersPage::class])->resources([PublicGardenResource::class, MembersGardenResource::class])->profile()))->toBe([])
        // The setting with no page that takes it up protects nothing and claims nothing.
        ->and(($this->check)(Panel::make()->id('empty')->requiresEmailVerification()->pages([LobbyPage::class])))->toBe([]);
});

it('reports nothing for a condition that cannot be evaluated outside a request, and still the page that alone asks', function (): void {
    $broken = static fn(string $id): Panel => Panel::make()->id($id)->requiresEmailVerification(static fn(): bool => throw new RuntimeException('No request.'));

    expect(($this->check)($broken('closed')->pages([MembersPage::class])))->toBe([]);

    $findings = ($this->check)($broken('mixed')->pages([MembersPage::class, AskingPage::class]));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain(AskingPage::class)->not->toContain(MembersPage::class);
});

it('leaves a resource no service registers to the routes, whose failure it is', function (): void {
    $panels = $this::panelRegistryOf(Panel::make()->id('open')->resources(['App\\MissingResource']));
    $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));
    $check = new UnenforcedEmailVerificationCheck($this::getContainer()->get(ResourceRegistry::class));

    // The runner reports a source once however many checks need it, where an error of the check's own would repeat it.
    expect(fn(): array => $this::securityFindings($check, $panels, router: $router))->toThrow(SourceUnavailable::class, 'The routes could not be loaded');
});

it("finds nothing in the kernel's panels, and throws over none of them", function (): void {
    $findings = $this::securityFindings(new UnenforcedEmailVerificationCheck($this::getContainer()->get(ResourceRegistry::class)));

    expect($findings)->toBe([]);
});
