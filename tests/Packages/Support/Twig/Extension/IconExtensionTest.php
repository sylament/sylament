<?php

declare(strict_types=1);

use Sylament\Support\Enums\IconSize;
use Sylament\Support\Icons\IconManager;
use Sylament\Tests\Fixtures\Support\Icons\Icon;
use Sylament\Tests\Fixtures\Support\Icons\SizedIcon;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

it('renders nothing for a blank icon, and the icon once one is given', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate('<div>{{ sy_generate_icon_html(icon) }}</div>');

    expect(new Crawler($template->render(['icon' => null]))->filter('div')->html())->toBe('')
        ->and(new Crawler($template->render(['icon' => ' ']))->filter('div')->html())->toBe('')
        ->and(new Crawler($template->render(['icon' => 'support:star'])))->toContainElement('div svg', 'Star');
});

it('wraps a Markup icon in a medium icon span', function (): void {
    $html = $this::getContainer()->get('twig')->createTemplate('{{ sy_generate_icon_html(icon) }}')->render([
        'icon' => new Markup('<svg><title>Inline</title></svg>', 'UTF-8'),
    ]);

    expect(new Crawler($html))->toContainElement('span' . SupportSelectors::ICON . SupportSelectors::MEDIUM . ' svg', 'Inline');
});

it('renders an image path as a decorative image unless the caller names it', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate('{{ sy_generate_icon_html("/images/logo.png", attributes: attributes) }}');

    expect(new Crawler($template->render(['attributes' => null]))->filter('img' . SupportSelectors::ICON . '[src="/images/logo.png"]')->attr('alt'))->toBe('')
        ->and(new Crawler($template->render(['attributes' => ['alt' => 'Logo']]))->filter('img')->attr('alt'))->toBe('Logo')
        ->and(new Crawler($template->render(['attributes' => ['aria-label' => 'Logo']]))->filter('img[aria-label="Logo"]')->attr('alt'))->toBeNull();
});

it('draws a named icon at the medium size unless sized, an unknown size drawing it medium', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate('{{ sy_generate_icon_html("support:star", size: size) }}');

    expect(new Crawler($template->render(['size' => null])))->toContainElement('svg' . SupportSelectors::ICON . SupportSelectors::MEDIUM, 'Star')
        ->and(new Crawler($template->render(['size' => IconSize::Large])))->toContainElement('svg' . SupportSelectors::ICON . SupportSelectors::size('lg'), 'Star')
        ->and(new Crawler($template->render(['size' => 'xs'])))->toContainElement('svg' . SupportSelectors::ICON . SupportSelectors::size('xs'), 'Star')
        ->and(new Crawler($template->render(['size' => 'huge'])))->toContainElement('svg' . SupportSelectors::ICON . SupportSelectors::MEDIUM, 'Star');
});

it('draws the icon an alias resolves to over the given one, and the given one for an unregistered alias', function (): void {
    $this::getContainer()->get(IconManager::class)->register(['support.favourite' => 'support:heart']);
    $template = $this::getContainer()->get('twig')->createTemplate('{{ sy_generate_icon_html("support:star", alias) }}');

    expect(new Crawler($template->render(['alias' => ['support.missing', 'support.favourite']])))->toContainElement('svg', 'Heart')
        ->and(new Crawler($template->render(['alias' => 'support.missing'])))->toContainElement('svg', 'Star');
});

it('draws an enum by its value and a scalable icon by its name for the size', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate('{{ sy_generate_icon_html(icon, size: "lg") }}');

    expect(new Crawler($template->render(['icon' => Icon::Star])))->toContainElement('svg', 'Star')
        ->and(new Crawler($template->render(['icon' => SizedIcon::Star])))->toContainElement('svg', 'Star, large');
});
