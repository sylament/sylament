<?php

declare(strict_types=1);

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Html;
use Sylament\Schemas\Components\Section;
use Sylament\Support\Components\ViewComponent;
use Sylament\Tests\Fixtures\Schemas\ExtraDataHtml;

it('renders the default template until template() names one', function (): void {
    $html = new class extends Html {
        protected string $template;
    }
    ->content('<p>Greeting</p>')
    ->defaultTemplate('@Fixtures/schemas/template-context.html.twig');

    expect($this->renderSchemaComponent($html))->toContainElement('[data-template="context"] [data-variable="component"]', '<p>Greeting</p>')
        ->and($this->renderSchemaComponent($html->template('@SylamentSchemas/partials/Html/index.html.twig')))->toContainElement('p', 'Greeting')
        ->not->toContainElement('[data-template]');
});

it("keeps the template when template(null) is called, as Filament's view(null)", function (): void {
    $html = Html::make('<p>Greeting</p>')
        ->defaultTemplate('@Fixtures/schemas/template-context.html.twig')
        ->template(null);

    expect($this->renderSchemaComponent($html))->toContainElement('p', 'Greeting')
        ->not->toContainElement('[data-template]');
});

it('lets a subclass redeclare $template as a string', function (): void {
    $section = new class extends Section {
        protected string $template = '@Fixtures/schemas/template-context.html.twig';
    };
    $page = new class extends Page {
        protected string $template = '@Fixtures/panels/templated-page.html.twig';
    };

    expect($section->getTemplate())->toBe('@Fixtures/schemas/template-context.html.twig')
        ->and($page->getTemplate())->toBe('@Fixtures/panels/templated-page.html.twig');
});

it("hands the template the component, the extra data and each data layer, template()'s and templateData()'s, in order, the later key winning", function (): void {
    $html = ExtraDataHtml::make('Greeting')
        ->template('@Fixtures/schemas/template-context.html.twig', ['first' => 'template() layer'])
        ->templateData(['source' => 'first layer'])
        ->templateData(fn (): array => ['source' => 'second layer']);

    expect($this->renderSchemaComponent($html))
        ->toContainElement('[data-variable="component"]', 'Greeting')
        ->toContainElement('[data-variable="extra"]', 'extra data')
        ->toContainElement('[data-variable="first"]', 'template() layer')
        ->toContainElement('[data-variable="source"]', 'second layer')
        ->toContainElement('[data-variable="attributes"]', 'undefined');
});

it('renders nothing without a template', function (): void {
    expect(new class extends ViewComponent {}->render($this::getContainer()->get('twig')))->toBeNull();
});
