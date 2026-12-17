<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Pages\GreetingPage;
use Sylament\Tests\Fixtures\Panels\Pages\LocalizedPage;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Symfony\Component\HttpFoundation\Request;

it('runs a panel configureUsing() closure after the id is set', function (): void {
    $seen = null;

    Panel::configureUsing(
        function (Panel $panel) use (&$seen): void {
            $seen = $panel->getId();
        },
        during: fn(): Panel => Panel::make()->id('panel-configured'),
    );

    expect($seen)->toBe('panel-configured');
});

it('runs boot callbacks in order with the panel, and ignores a null one', function (): void {
    $calls = [];
    $panel = Panel::make()->id('panel-booted')
        ->bootUsing(function (Panel $panel) use (&$calls): void {
            $calls[] = ['first', $panel];
        })
        ->bootUsing(null)
        ->bootUsing(function (Panel $panel) use (&$calls): void {
            $calls[] = ['second', $panel];
        });

    $panel->boot();

    expect($calls)->toBe([['first', $panel], ['second', $panel]]);
});

it('boots its plugins before its boot callbacks, once per main request', function (): void {
    $this->visit('/greeting-a/greeting-page');
    $get = $this::getContainer()->get(HookLog::class)->hooks;

    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'greeting-a']));
    $this->createLiveComponent(GreetingPage::class, ['panelId' => 'greeting-a'])->refresh();

    expect($get)->toBe(['greeting-a: plugin boot', 'greeting-a: boot callback'])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['greeting-a: plugin boot', 'greeting-a: boot callback']);
});

describe('a per-panel locale', function (): void {
    it("serves the page in the locale its boot switches to, on the document's root and in its texts", function (): void {
        $page = $this->visit('/localized/localized-page');

        expect([$page->filter('html')->attr('lang'), $page->filter('html')->attr('dir')])->toBe(['sk', 'ltr'])
            ->and($page)->toContainElement(SchemasSelectors::TEXT, 'Ahoj (preložené)');
    });

    it('keeps the locale its boot switches to on a live re-render', function (): void {
        $page = $this->createLiveComponent(LocalizedPage::class, ['panelId' => 'localized'])->refresh()->render()->crawler();

        expect($page)->toContainElement(SchemasSelectors::TEXT, 'Ahoj (preložené)');
    });

    it('keeps the locale its boot switches to inside every action of a batch, and on the re-render after it', function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->catchExceptions(false);
        $client->disableReboot();

        $this->visit('/palette-a/palette-page', client: $client);
        $props = $this->renderedLiveProps($this->visit('/localized/localized-page', client: $client));
        $greet = ['name' => 'mountAction', 'args' => ['name' => 'greet']];

        $client->request('POST', '/localized/localized-page/_live/' . str_replace('\\', ':', LocalizedPage::class) . '/_batch', ['data' => json_encode(['props' => $props, 'actions' => [$greet, $greet]], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);

        expect($client->getResponse()->getStatusCode())->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['Ahoj (preložené)', 'Ahoj (preložené)'])
            ->and($client->getCrawler())->toContainElement(SchemasSelectors::TEXT, 'Ahoj (preložené)');
    });
});
