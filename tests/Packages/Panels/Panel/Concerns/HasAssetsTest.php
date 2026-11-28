<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Support\Assets\Asset;
use Sylament\Support\Assets\Css;
use Sylament\Support\Assets\Theme;
use Symfony\Component\DomCrawler\Crawler;

it("links the panel's sheets, its plugins' included, grouped by package in the order each package first registers one", function (): void {
    $packages = $this::getContainer()->get('assets.packages');

    $sheets = $this->visit('/panel-stylesheets')->filter('head link[rel="stylesheet"]')->each(fn (Crawler $link): string => (string) $link->attr('href'));

    expect(array_slice($sheets, 2))->toBe([
        $packages->getUrl('styles/stylesheets/panel-first.css'),
        $packages->getUrl('styles/stylesheets/panel-second.css'),
        $packages->getUrl('styles/stylesheets/plugin.css'),
    ]);
});

it('refuses a theme, naming theme(), and any asset that is no stylesheet', function (): void {
    expect(fn (): Panel => Panel::make()->assets([Theme::make('studio', 'styles/panel-theme.css')]))->toThrow(
        LogicException::class,
        'Panel::assets() takes no theme: the theme "studio" replaces Sylament\'s sheet, so the panel names it through Panel::theme().',
    )
        ->and(fn (): Panel => Panel::make()->assets([new class ('font') extends Asset {}]))->toThrow(
            LogicException::class,
            'Panel::assets() takes only stylesheets (Sylament\Support\Assets\Css): the asset "font" is a ',
        )
        ->and(fn (): Panel => Panel::make()->assets(['styles/x.css']))->toThrow(
            LogicException::class,
            'Panel::assets() takes only stylesheets (Sylament\Support\Assets\Css): it was handed a string, so wrap a sheet\'s path as Css::make(\'<id>\', \'<path>\').',
        );
});

it('refuses a whole call before it files any sheet it was handed under the package', function (): void {
    $panel = Panel::make();
    $sheet = Css::make('a', 'styles/stylesheets/panel-first.css');

    expect(fn (): Panel => $panel->assets([$sheet, Theme::make('studio', 'styles/panel-theme.css')], 'fixtures/panel'))->toThrow(LogicException::class, 'Panel::assets() takes no theme')
        ->and($sheet->getPackage())->toBeNull()
        ->and($panel->getAssets())->toBe([]);
});
