<?php

declare(strict_types=1);

use Sylament\Support\Twig\TemplateRenderer;
use Sylament\Tests\Fixtures\Support\RenderCount;
use Symfony\Component\DomCrawler\Crawler;

use function Sylament\Support\template;

it("merges extra context over the template's own and remembers no render made with it", function (): void {
    $renderer = $this::getContainer()->get(TemplateRenderer::class);
    $template = template('@Fixtures/support/counted-greeting.html.twig', ['greeting' => 'Hello', 'count' => new RenderCount()]);
    $render = static fn (array $context = []): Crawler => new Crawler((string) $renderer->render($template, $context));

    expect($render(['greeting' => 'Hi']))->toContainElement('p', 'Hi, render 1')
        ->and($render(['greeting' => 'Hi']))->toContainElement('p', 'Hi, render 2')
        ->and($render())->toContainElement('p', 'Hello, render 3')
        ->and($render())->toContainElement('p', 'Hello, render 3');
});
