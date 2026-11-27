<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Actions\RenderHooksHost;
use Sylament\Tests\Fixtures\Actions\SchemaDeclarationHost;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it("renders an action modal's hooks around its content, its schema and its content footer, under its host's scope, each given the action", function (): void {
    $modal = $this->createLiveComponent(RenderHooksHost::class)->mountAction('hooked')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal->filter('[data-hook], [data-slot], input')->each(static fn (Crawler $part): ?string => $part->attr('data-hook') ?? $part->attr('data-slot') ?? $part->attr('name')))->toBe([
        'actions::modal.custom-content.before',
        'content',
        'actions::modal.custom-content.after',
        'actions::modal.schema.before',
        'title',
        'actions::modal.schema.after',
        'actions::modal.custom-content-footer.before',
        'footer',
        'actions::modal.custom-content-footer.after',
    ])
        ->and($modal->filter('[data-hook]')->each(static fn (Crawler $hook): string => $hook->text()))->each->toBe('hooked')
        ->and($modal)->toContainElement('[data-slot="footer"]', 'After the form');
});

it('renders the schema hooks only around a schema', function (): void {
    $modal = $this->createLiveComponent(RenderHooksHost::class)->mountAction('schemaless')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal->filter('[data-hook]')->each(static fn (Crawler $hook): ?string => $hook->attr('data-hook')))->toBe([
        'actions::modal.custom-content.before',
        'actions::modal.custom-content.after',
        'actions::modal.custom-content-footer.before',
        'actions::modal.custom-content-footer.after',
    ]);
});

it("renders no hook scoped to another host in a host's action modal", function (): void {
    $modal = $this->createLiveComponent(SchemaDeclarationHost::class)->mountAction('layered')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal)->toContainElement('[data-slot="footer"]')
        ->and($modal->filter('[data-hook]'))->toHaveCount(0);
});
