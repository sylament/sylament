<?php

declare(strict_types=1);

use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\Pages\GreetingPage;
use Sylament\Tests\Fixtures\Panels\Plugins\DecoratedGreetingPlugin;
use Sylament\Tests\Fixtures\Panels\Plugins\GreetingPlugin;
use Sylament\Tests\Fixtures\Panels\Plugins\TemplateSwapPlugin;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Symfony\Component\HttpFoundation\Request;

it('makes a distinct plugin per call with its constructor services, and each panel holds its own', function (): void {
    $first = GreetingPlugin::make();
    $registry = $this::getContainer()->get(PanelRegistry::class);

    expect($first)->not->toBe(GreetingPlugin::make())
        ->and($first->hookLog)->toBe($this::getContainer()->get(HookLog::class))
        ->and($registry->get('greeting-a')?->getPlugin('greeting'))->not->toBe($registry->get('greeting-b')?->getPlugin('greeting'));
});

it('makes the decorator that replaces a plugin, a new one per call, and finds it on the panel', function (): void {
    $this::bootKernel(['environment' => 'decorated_components']);
    $panel = $this::getContainer()->get(PanelRegistry::class)->get('greeting-a') ?? throw new LogicException('No greeting-a panel.');
    $made = GreetingPlugin::make();

    expect($made)->toBeInstanceOf(DecoratedGreetingPlugin::class)
        ->and($made)->not->toBe(GreetingPlugin::make())
        ->and(GreetingPlugin::get($panel))->toBeInstanceOf(DecoratedGreetingPlugin::class)
        ->and($panel->getPlugin('greeting'))->toBeInstanceOf(DecoratedGreetingPlugin::class);
});

describe('get()', function (): void {
    it("answers the current panel's plugin on a panel page's GET and on its live requests", function (): void {
        $visited = $this->visit('/greeting-a/greeting-page');

        $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'greeting-a']));

        expect($visited)->toContainElement(SchemasSelectors::TEXT, 'Hello from A')
            ->and($this->createLiveComponent(GreetingPage::class, ['panelId' => 'greeting-b'])->refresh()->render()->crawler())->toContainElement(SchemasSelectors::TEXT, 'Hello from B');
    });

    it('answers the plugin of the panel it is given', function (): void {
        $panel = $this::getContainer()->get(PanelRegistry::class)->get('greeting-b') ?? throw new LogicException('No greeting-b panel.');

        expect(GreetingPlugin::get($panel))->toBe($panel->getPlugin('greeting'))
            ->and(GreetingPlugin::get($panel)->getGreeting())->toBe('Hello from B');
    });

    it('refuses a panel the plugin is not registered for, naming both', function (): void {
        $panel = $this::getContainer()->get(PanelRegistry::class)->get('greeting-b') ?? throw new LogicException('No greeting-b panel.');

        expect(fn(): TemplateSwapPlugin => TemplateSwapPlugin::get($panel))->toThrow(
            LogicException::class,
            sprintf('Plugin [%s] is not registered for panel [greeting-b].', TemplateSwapPlugin::class),
        );
    });
});

it('swaps a template from its boot() in its own panel only, request by request on one kernel', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $swapped = '[data-fixture-swapped-input]';

    $first = $this->visit('/greeting-a/greeting-page', client: $client);
    $other = $this->visit('/greeting-b/greeting-page', client: $client);
    $again = $this->visit('/greeting-a/greeting-page', client: $client);

    expect($first)->toContainElement($swapped, 'Swapped input title')
        ->and($other->filter($swapped)->count())->toBe(0)
        ->and($other->filter('input[id$="title"]')->count())->toBe(1)
        ->and($again)->toContainElement($swapped, 'Swapped input title');
});
