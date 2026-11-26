<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;
use Sylament\Support\Components\ViewComponent;
use Symfony\Component\DomCrawler\Crawler;

it('renders a component unescaped, and nothing for no component or one without a template', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate('<div data-slot="rendered">{{ sy_render_component(rendered) }}</div><div data-slot="none">{{ sy_render_component(none) }}</div><div data-slot="untemplated">{{ sy_render_component(untemplated) }}</div>');

    $page = new Crawler($template->render([
        'rendered' => Html::make('<p>Greeting</p>'),
        'none' => null,
        'untemplated' => new class extends ViewComponent {},
    ]));

    expect($page)->toContainElement('[data-slot="rendered"] p', 'Greeting')
        ->and($page->filter('[data-slot="none"]')->html())->toBe('')
        ->and($page->filter('[data-slot="untemplated"]')->html())->toBe('');
});
