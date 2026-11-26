<?php

declare(strict_types=1);

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Components\BadgeComponent;
use Sylament\Support\Twig\Extension\ColorExtension;
use Symfony\Component\DomCrawler\Crawler;

it('emits nothing when nothing is registered over the shipped palettes', function (): void {
    expect($this::getContainer()->get('twig')->createTemplate('{{ sylament_styles() }}')->render())->toBe('');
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
