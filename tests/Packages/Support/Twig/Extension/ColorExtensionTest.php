<?php

declare(strict_types=1);

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Components\BadgeComponent;
use Sylament\Support\Twig\Extension\ColorExtension;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Error\RuntimeError;

it("links Sylament's sheet, then its fonts sheet, then the palette, ahead of the application's own CSS, tracking none of them", function (): void {
    $this::getContainer()->get(ColorManager::class)->register(['brand' => Color::Teal]);
    $packages = $this::getContainer()->get('assets.packages');

    $head = new Crawler($this::getContainer()->get('twig')->render('@Fixtures/support/application-page.html.twig'))->filter('head > link[rel="stylesheet"], head > style');

    expect($head->each(fn (Crawler $element): string => $element->nodeName() === 'style' ? 'palette' : (string) $element->attr('href')))->toBe([
        $packages->getUrl('@sylament/support/styles/index.css'),
        $packages->getUrl('@sylament/support/styles/fonts.css'),
        'palette',
        $packages->getUrl('styles/application.css'),
    ])
        ->and($head->filter('[data-turbo-track]'))->toHaveCount(0);
});

it('prints no palette style when nothing is registered over the shipped palettes', function (): void {
    $styles = new Crawler($this::getContainer()->get('twig')->createTemplate('<head>{{ sylament_styles() }}</head>')->render());

    expect($styles->filter('link[rel="stylesheet"]'))->toHaveCount(2)
        ->and($styles->filter('style'))->toHaveCount(0);
});

it("links the theme it is handed in place of Sylament's sheet, still beside the fonts sheet", function (): void {
    $packages = $this::getContainer()->get('assets.packages');

    $links = new Crawler($this::getContainer()->get('twig')->createTemplate("<head>{{ sylament_styles(theme: 'styles/panel-theme.css') }}</head>")->render())->filter('link[rel="stylesheet"]');

    expect($links->each(fn (Crawler $link): string => (string) $link->attr('href')))->toBe([
        $packages->getUrl('styles/panel-theme.css'),
        $packages->getUrl('@sylament/support/styles/fonts.css'),
    ]);
});

it('refuses a theme path AssetMapper does not know, naming it', function (): void {
    expect(fn (): string => $this::getContainer()->get('twig')->createTemplate("{{ sylament_styles(theme: 'styles/nope.css') }}")->render())
        ->toThrow(RuntimeError::class, 'The stylesheet "styles/nope.css" is no asset AssetMapper knows');
});

it('writes the attributes it is handed on every link and style it prints', function (): void {
    $this::getContainer()->get(ColorManager::class)->register(['brand' => Color::Teal]);

    $printed = new Crawler($this::getContainer()->get('twig')->createTemplate("<head>{{ sylament_styles(attributes: {'data-turbo-track': 'reload'}) }}</head>")->render())->filter('link, style');

    expect($printed)->toHaveCount(3)
        ->and($printed->each(fn (Crawler $element): ?string => $element->attr('data-turbo-track')))->toBe(['reload', 'reload', 'reload']);
});

it('emits a :root palette and a swap class for a newly named palette', function (): void {
    $this::getContainer()->get(ColorManager::class)->register(['brand' => Color::Teal]);

    $styles = new Crawler($this::getContainer()->get('twig')->createTemplate('{{ sylament_styles() }}')->render())->filter('style')->text();

    expect($styles)->toContain(
        ':root {',
        '--sy-brand-500: ' . Color::Teal[500] . ';',
        '.sy-color-brand {',
        '--sy-color-500: var(--sy-brand-500);',
    );
});

it('writes the nonce it is handed, escaped, on the style element, and none otherwise', function (): void {
    $this::getContainer()->get(ColorManager::class)->register(['brand' => Color::Teal]);
    $twig = $this::getContainer()->get('twig');

    expect(new Crawler($twig->createTemplate('{{ sylament_styles(nonce: \'a"b\') }}')->render())->filter('style')->attr('nonce'))->toBe('a"b')
        ->and(new Crawler($twig->createTemplate('{{ sylament_styles() }}')->render())->filter('style')->attr('nonce'))->toBeNull();
});

it('emits a :root override and no swap class for a redefined default, and nothing for an unchanged one', function (): void {
    $this::getContainer()->get(ColorManager::class)->register(['primary' => Color::Rose, 'warning' => Color::Amber]);

    $styles = new Crawler($this::getContainer()->get('twig')->createTemplate('{{ sylament_styles() }}')->render())->filter('style')->text();

    expect($styles)->toContain('--sy-primary-500: ' . Color::Rose[500] . ';')
        ->not->toContain('.sy-color-primary')
        ->not->toContain('--sy-warning-');
});

it('strips a palette name to name characters and drops a value outside CSS colour syntax', function (): void {
    $this::getContainer()->get(ColorManager::class)->register([
        'bra"nd<' => array_replace(Color::Teal, [500 => 'oklch(0.5 0.1 20); } body { color: red']),
    ]);

    $styles = new Crawler($this::getContainer()->get('twig')->createTemplate('{{ sylament_styles() }}')->render())->filter('style')->text();

    expect($styles)->toContain('.sy-color-brand {', '--sy-brand-400: ' . Color::Teal[400] . ';', '--sy-brand-500: ;')
        ->not->toContain('body')
        ->not->toContain('"')
        ->not->toContain('<');
});

it('gives a blank colour, an empty palette included, no classes and no styles', function (string|array|null $color): void {
    expect($this::getContainer()->get(ColorExtension::class)->colorAttributes(BadgeComponent::class, $color))->toBe(['class' => [], 'style' => []]);
})->with([
    'no colour' => [null],
    'an empty palette' => [[]],
]);

it("gives a palette name the policy's classes and no style", function (): void {
    $div = new Crawler($this::getContainer()->get('twig')->createTemplate('<div {{ sy_attrs(sy_color_attributes(policy, color)) }}></div>')->render([
        'policy' => BadgeComponent::class,
        'color' => 'primary',
    ]))->filter('div');

    expect(explode(' ', (string) $div->attr('class')))->toContain('sy-color', 'sy-color-primary')
        ->and($div->attr('style'))->toBeNull();
});

it('gives a shade map the sy-color class and its shades as custom properties', function (): void {
    $div = new Crawler($this::getContainer()->get('twig')->createTemplate('<div {{ sy_attrs(sy_color_attributes(policy, color)) }}></div>')->render([
        'policy' => BadgeComponent::class,
        'color' => Color::Teal,
    ]))->filter('div');

    expect($div->attr('class'))->toBe('sy-color')
        ->and($div->attr('style'))->toContain('--sy-color-500: ' . Color::Teal[500]);
});
