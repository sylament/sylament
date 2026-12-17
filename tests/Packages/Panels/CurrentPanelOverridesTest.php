<?php

declare(strict_types=1);

use Sylament\Panels\CurrentPanel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

it("gives each panel's page its own palette, shades and alias icons on loads in one kernel, and the app-wide ones outside any panel", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $outside = fn(): array => PalettePage::look(new Crawler($this::getContainer()->get('twig')->createTemplate(<<<'TWIG'
        <html><head>{{ sylament_styles() }}</head><body>
        <twig:SylamentSupport:Button color="primary" data-palette="button">Go</twig:SylamentSupport:Button>
        <twig:SylamentSupport:Badge color="primary" data-palette="badge">New</twig:SylamentSupport:Badge>
        <span data-palette="icon"><twig:SylamentSupport:Icon icon="support:star" alias="palette.mark" /></span>
        </body></html>
        TWIG)->render()));

    $before = $outside();
    $a = PalettePage::look($this->visit('/palette-a/palette-page', client: $client));
    $b = PalettePage::look($this->visit('/palette-b/palette-page', client: $client));
    $aAgain = PalettePage::look($this->visit('/palette-a/palette-page', client: $client));
    $after = $outside();

    expect([$a['primary'], $a['brand'], $a['icon'], $a['action']])->toBe([Color::Yellow[500], false, 'Star, medium', 'Star, medium'])
        ->and($a['button'])->toContain('sy-bg-color-400', 'dark:hover:sy-text-color-900')
        ->and([$b['primary'], $b['brand'], $b['icon'], $b['action']])->toBe([Color::Slate[500], true, 'Star, large', 'Star, large'])
        ->and($b['button'])->toContain('sy-bg-color-600', 'sy-text-color-50')
        ->and($b['badge'])->toContain('sy-text-color-500', 'dark:sy-text-color-300')
        ->and($aAgain)->toBe($a)
        ->and([$before['primary'], $before['brand'], $before['icon']])->toBe(['default', false, 'Star'])
        ->and($before['button'])->toContain('sy-bg-color-600', 'dark:hover:sy-text-color-0')
        ->and($after)->toBe($before);
});

it("keeps a panel's palette and icons on a live re-render that follows another panel's page", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $this->visit('/palette-a/palette-page', client: $client);
    $b = PalettePage::look($this->createLiveComponent(PalettePage::class, ['panelId' => 'palette-b'], client: $client)->refresh()->render()->crawler());

    expect([$b['icon'], $b['action']])->toBe(['Star, large', 'Star, large'])
        ->and($b['button'])->toContain('sy-bg-color-600', 'sy-text-color-50')
        ->and($b['badge'])->toContain('sy-text-color-500', 'dark:sy-text-color-300');
});

it("resolves the panel's icons and shades inside every action of a batch", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->catchExceptions(false);
    $client->disableReboot();

    $this->visit('/palette-a/palette-page', client: $client);
    $props = $this->renderedLiveProps($this->visit('/palette-b/palette-page', client: $client));
    $stamp = ['name' => 'mountAction', 'args' => ['name' => 'stamp']];

    $client->request('POST', '/palette-b/palette-page/_live/' . str_replace('\\', ':', PalettePage::class) . '/_batch', ['data' => json_encode(['props' => $props, 'actions' => [$stamp, $stamp]], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['support:star-lg', 'sy-color sy-color-primary sy-text-color-500 dark:sy-text-color-300', 'support:star-lg', 'sy-color sy-color-primary sy-text-color-500 dark:sy-text-color-300']);
});

it('answers app-wide to a provider reading a color and an icon while the panels build for a request inside a panel', function (): void {
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'palette-a']));

    expect($this::getContainer()->get(CurrentPanel::class)->get()?->getId())->toBe('palette-a')
        ->and($this::getContainer()->get(PanelRegistry::class)->get('color-reading')?->getBrandName())->toBe(Color::Plum[500] . ' none');
});
