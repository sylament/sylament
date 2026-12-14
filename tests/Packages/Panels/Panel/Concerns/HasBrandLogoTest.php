<?php

declare(strict_types=1);

use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it("hands the shell the brand's logo, its dark-mode variant and their height", function (): void {
    $page = $this->visit('/panel-branded');

    expect($page->filter(Selectors::LOGO_LIGHT)->attr('src'))->toBe('/brand/acme.svg')
        ->and($page->filter(Selectors::LOGO_DARK)->attr('src'))->toBe('/brand/acme-dark.svg')
        ->and(array_unique($page->filter(Selectors::LOGO)->each(fn($logo): ?string => $logo->attr('style'))))->toBe(['height: 2rem']);
});

it('renders a template given as its logo once in a request and afresh on the next request of one kernel, and one a closure returns with the panel it is injected', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $titles = static fn(Crawler $page, string $logo): array => array_unique($page->filter($logo . ' title')->each(static fn(Crawler $title): string => $title->text()));

    $first = $this->visit('/templated-brand/notes-page', client: $client);
    $second = $this->visit('/templated-brand/notes-page', client: $client);

    expect($titles($first, Selectors::LOGO_LIGHT))->toBe(['Acme, render 1'])
        ->and($titles($first, Selectors::LOGO_DARK))->toBe(['Acme at night'])
        ->and($titles($second, Selectors::LOGO_LIGHT))->toBe(['Acme, render 2']);
});

it('links a logo given as an AssetMapper logical path at its versioned URL on a served page', function (): void {
    $container = $this::getContainer();
    $panel = $container->get(PanelRegistry::class)->get('panel-appearance');
    $panel->brandLogo('uploads/pixel.png');

    $srcs = $this->visit('/panel-appearance')->filter('img' . Selectors::LOGO)->each(fn(Crawler $img): ?string => $img->attr('src'));

    expect(array_values(array_unique($srcs)))->toBe([$container->get('assets.packages')->getUrl('uploads/pixel.png')]);
});
