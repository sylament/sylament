<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ChainLastNoteLogbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\GatedNotesPage;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\NoteLogbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\RecordLastNoteLogbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\UnreportedNoteLogbook;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Metadata\LivePropMetadata;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    expect($this->client)->toBeInstanceOf(KernelBrowser::class);

    // The logbook voter lets only its owner update a logbook, and the gated page opens only for ROLE_ADMIN.
    $this->admin = new User('ada', ['ROLE_ADMIN']);
    $this->stranger = new User('bob');
    $this->seed($this->logbook = new Logbook('Voyage', owner: 'ada'));

    $this->status = function (string $uri, ?User $user): int {
        if ($user instanceof User) {
            $this->client->loginUser($user);
        }

        $this->client->request('GET', $uri);

        return $this->client->getResponse()->getStatusCode();
    };

    $this->open = function (string $uri, User $user): Crawler {
        $this->client->loginUser($user);

        return $this->visit($uri, client: $this->client);
    };

    // Posts the snapshot the page rendered, signed in as the user given, with the writes the client sends.
    $this->replay = function (Crawler $page, User $user, array $updated = []): int {
        $this->client->loginUser($user);
        $this->client->request('POST', (string) $page->filter(Selectors::PAGE)->attr('data-live-url-value'), ['data' => json_encode(['props' => $this->renderedLiveProps($page), 'updated' => (object) $updated], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        return $this->client->getResponse()->getStatusCode();
    };
});

it('refuses a custom page whose canAccess() refuses, on the load and on a live request', function (): void {
    $page = ($this->open)('/page-gates/gated-notes', $this->admin);

    expect(($this->status)('/page-gates/gated-notes', $this->stranger))->toBe(403)
        ->and(($this->replay)($page, $this->admin))->toBe(200)
        ->and(($this->replay)($page, $this->stranger))->toBe(403);
});

it('answers a guest through the firewall and a signed-in user 403', function (): void {
    expect(($this->status)('/page-gates/gated-notes', null))->toBe(401)
        ->and(($this->status)('/page-gates/gated-notes', $this->stranger))->toBe(403);
});

it('refuses before any onUpdated hook runs, whichever prop the check reads hydrates last', function (string $page, string $path, string $last): void {
    $order = array_map(static fn(LivePropMetadata $prop): string => $prop->getName(), [...$this::getContainer()->get('ux.live_component.metadata_factory')->getMetadata(str_replace('\\', ':', $page))->getAllLivePropsMetadata(null)]);
    $rendered = ($this->open)(sprintf($path, $this->logbook->id), $this->admin);

    $allowed = ($this->replay)($rendered, $this->admin, ['note' => 'Inked']);
    $allowedHooks = $this::getContainer()->get(HookLog::class)->hooks;
    $refused = ($this->replay)($rendered, $this->stranger, ['note' => 'Smudged']);

    expect(array_last(array_values(array_intersect($order, ['record', 'parentRecords', 'panelId']))))->toBe($last)
        ->and($allowed)->toBe(200)
        ->and($allowedHooks)->toContain('updatedNote')
        ->and($refused)->toBe(403)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->not->toContain('updatedNote');
})->with([
    'a custom page, its panel' => [GatedNotesPage::class, '/page-gates/gated-notes', 'panelId'],
    'a record page, its panel' => [NoteLogbook::class, '/page-gates/noted-logbooks/%d/notes', 'panelId'],
    'a record page, its parent chain' => [ChainLastNoteLogbook::class, '/page-gates/noted-logbooks/%d/chain-last', 'parentRecords'],
    'a record page, its record' => [RecordLastNoteLogbook::class, '/page-gates/noted-logbooks/%d/record-last', 'record'],
]);

it('refuses a snapshot that lacks a prop the check reads', function (): void {
    $props = [...$this::getContainer()->get('ux.live_component.metadata_factory')->getMetadata(str_replace('\\', ':', UnreportedNoteLogbook::class))->getAllLivePropsMetadata(null)];
    $record = array_find($props, static fn(LivePropMetadata $prop): bool => $prop->getName() === 'record');
    $rendered = ($this->open)("/page-gates/noted-logbooks/{$this->logbook->id}/unreported", $this->admin);

    expect($record)->toBeInstanceOf(LivePropMetadata::class)
        ->and($record?->hydrateMethod())->toBeNull()
        ->and(($this->replay)($rendered, $this->admin))->toBe(200)
        ->and(($this->replay)($rendered, $this->stranger))->toBe(403);
});
