<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\EmbeddedSchema;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Schemas\EmbeddedSchemaHost;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('renders the schema of its host it is named by where it sits, and no schema it is not named by', function (): void {
    $page = $this->createLiveComponent(EmbeddedSchemaHost::class)->render()->crawler();

    expect($page)->toContainElement(Selectors::schemaKeyed('page'), 'Before Notes Title After Archive')
        ->toContainElement('label', 'Notes')
        ->not->toContainElement('label', 'Reason');
});

it('repeats the ids of a schema its host also renders elsewhere, and not those of one it renders nowhere else', function (): void {
    $page = $this->createLiveComponent(EmbeddedSchemaHost::class)->render()->crawler();

    expect($page->filter('input[id="form.title"]'))->toHaveCount(2)
        ->and($page->filter('input[id="details.notes"]'))->toHaveCount(1);
});

it('stops only the render of its schema when hidden, which still validates its fields and returns their values', function (): void {
    $host = $this->validatingRecordMappingHost();
    $form = $host->makeSchema()->statePath('data')->components([TextInput::make('title')->required()]);
    $host->cacheSchema('form', $form);
    $twig = $this::getContainer()->get('twig');
    $render = static fn(bool $hidden): Crawler => new Crawler((string) $host->makeSchema()->components([EmbeddedSchema::make('form')->hidden($hidden)])->render($twig));
    $host->data = ['title' => 'Draft'];

    expect($render(hidden: false))->toContainElement('input[name="title"]')
        ->and($render(hidden: true))->not->toContainElement('input[name="title"]')
        ->and($form->getState())->toBe(['title' => 'Draft']);

    $host->data = ['title' => ''];

    expect(static fn(): array => $form->getState())->toThrow(ValidationException::class);
});
