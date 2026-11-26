<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;

it("hands the shell the brand's logo, its dark-mode variant and their height", function (): void {
    $page = $this->visit('/panel-branded');

    expect($page->filter(Selectors::LOGO_LIGHT)->attr('src'))->toBe('/brand/acme.svg')
        ->and($page->filter(Selectors::LOGO_DARK)->attr('src'))->toBe('/brand/acme-dark.svg')
        ->and(array_unique($page->filter(Selectors::LOGO)->each(fn ($logo): ?string => $logo->attr('style'))))->toBe(['height: 2rem']);
});

it('renders a template given as its logo once in a request, and afresh on the next request of one kernel', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $titles = fn (): array => array_unique($this->visit('/templated-brand/notes-page', client: $client)->filter(Selectors::LOGO . ' title')->each(static fn ($title): string => $title->text()));

    expect($titles())->toBe(['Acme, render 1'])
        ->and($titles())->toBe(['Acme, render 2']);
});
