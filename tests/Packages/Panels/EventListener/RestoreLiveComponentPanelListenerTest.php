<?php

declare(strict_types=1);

use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\PanelTrackingFilterableTable;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\AlignedColumnsTable;
use Symfony\Component\HttpFoundation\Request;

it("keeps a panel hook in the table of an application's own live component through its live re-renders", function (): void {
    $container = $this::getContainer();
    $client = $container->get('test.client');
    $client->catchExceptions(false);
    $client->disableReboot();

    $registry = $container->get(PanelRegistry::class);
    $registry->get('render-hooks')->renderHook('tables::header.before', static fn(): string => '<p class="panel-hook">hook</p>');

    $stack = $container->get('request_stack');
    $pageRequest = Request::create('/render-hooks/hooked-page');
    $pageRequest->attributes->set('_sylament_panel', 'render-hooks');
    $stack->push($pageRequest);

    $component = $this->createLiveComponent(AlignedColumnsTable::class, client: $client);
    $first = $component->render()->crawler();
    $stack->pop();

    $rerendered = $component->refresh()->render()->crawler();

    expect($first->filter('.panel-hook'))->toHaveCount(1)
        ->and($first->filter('[data-sy-panel]'))->toHaveCount(0)
        ->and($rerendered->filter('.sy-ta'))->not->toHaveCount(0)
        ->and($rerendered->filter('.panel-hook'))->toHaveCount(1);
});

it("builds a filterable table of an application's own live component before the panel is current on a live request", function (): void {
    $container = $this::getContainer();
    $client = $container->get('test.client');
    $client->catchExceptions(false);
    $client->disableReboot();

    $registry = $container->get(PanelRegistry::class);
    $registry->get('render-hooks')->renderHook('tables::header.before', static fn(): string => '<p class="panel-hook">hook</p>');

    $stack = $container->get('request_stack');
    $pageRequest = Request::create('/render-hooks/hooked-page');
    $pageRequest->attributes->set('_sylament_panel', 'render-hooks');
    $stack->push($pageRequest);

    $component = $this->createLiveComponent(PanelTrackingFilterableTable::class, client: $client);
    $first = $component->render()->crawler();
    $stack->pop();

    $rerendered = $component->refresh()->render()->crawler();

    expect($container->get(HookLog::class)->hooks)->toContain('table built in render-hooks')
        ->and($first->filter('.panel-hook'))->toHaveCount(1)
        ->and($rerendered->filter('.sy-ta'))->not->toHaveCount(0)
        ->and($rerendered->filter('.panel-hook'))->toHaveCount(1)
        ->and($rerendered->text())->toContain('Built in no panel');
});
