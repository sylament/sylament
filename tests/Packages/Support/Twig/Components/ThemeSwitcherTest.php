<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('offers a button per theme, each picking its theme and closing the menu it sits in, none pressed until the theme controller says so', function (): void {
    $switcher = $this->renderTwigComponent('SylamentSupport:ThemeSwitcher')->crawler()->filter(Selectors::THEME_SWITCHER . '[data-controller="sylament--support--theme"]');

    expect($switcher->attr(Selectors::THEME_SWITCHER_DEFAULT_MODE))->toBe('system')
        ->and($switcher->filter('button')->each(fn (Crawler $button): array => [
            $button->attr('data-theme'),
            $button->attr('aria-label'),
            $button->attr('aria-pressed'),
            $button->matches(Selectors::ACTIVE),
            $button->filter('svg')->text(),
            $button->attr('data-action'),
            $button->attr('data-sylament--support--theme-target'),
        ]))->toBe([
            ['light', 'Enable light theme', 'false', false, 'sun-20-solid', 'sylament--support--theme#select sylament--support--dropdown#close', 'button'],
            ['dark', 'Enable dark theme', 'false', false, 'moon-20-solid', 'sylament--support--theme#select sylament--support--dropdown#close', 'button'],
            ['system', 'Enable system theme', 'false', false, 'computer-desktop-20-solid', 'sylament--support--theme#select sylament--support--dropdown#close', 'button'],
        ]);
});

it("themes an application's own page through the head script partial, which listens for the theme event and follows the operating system from the mode it last applied, and the switcher, both on the default mode it passes", function (): void {
    $page = new Crawler($this::getContainer()->get('twig')->render('@Fixtures/support/application-page.html.twig'));

    expect($page->filter(Selectors::THEME_SCRIPT)->each(fn (Crawler $script): array => [$script->attr('data-default-mode'), str_contains($script->text(), "addEventListener('sy:theme-changed'"), str_contains($script->text(), "(state.mode ?? current()) === 'system'")]))->toBe([['light', true, true]])
        ->and($page->filter('body ' . Selectors::THEME_SWITCHER)->attr(Selectors::THEME_SWITCHER_DEFAULT_MODE))->toBe('light');
});
