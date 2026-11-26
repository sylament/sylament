<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;
use Sylament\Tests\Fixtures\Support\RenderCount;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

use function Sylament\Support\template;

it('renders one template once however often its getter is read', function (): void {
    $html = Html::make(template('@Fixtures/support/counted-greeting.html.twig', ['greeting' => 'Hello', 'count' => $count = new RenderCount()]));

    $reads = [$html->getContent(), $html->getContent(), $html->getContent()];

    expect($count->renders)->toBe(1)
        ->and($reads[2])->toBe($reads[0])
        ->and(new Crawler((string) $reads[2]))->toContainElement('p', 'Hello, render 1');
});

it('refuses a template on a component built without the container, naming its class and the template', function (): void {
    expect(fn (): mixed => new Html()->content(template('@Fixtures/support/counted-greeting.html.twig'))->getContent())
        ->toThrow(LogicException::class, 'The [' . Html::class . '] was built without the container, so it cannot render the template "@Fixtures/support/counted-greeting.html.twig"');
});

it('needs no renderer for a string or a Markup on a component built without the container', function (): void {
    expect($this->renderSchemaComponent(new Html()->content('<p>Plain words</p>')))->toContainElement('p', 'Plain words')
        ->and($this->renderSchemaComponent(new Html()->content(new Markup('<p>Marked words</p>', 'UTF-8'))))->toContainElement('p', 'Marked words');
});
