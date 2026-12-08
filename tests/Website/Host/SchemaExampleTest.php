<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/schema-example', [
        'forms/validated.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('name')->required()->minLength(3),\n    TextInput::make('city')->live(),\n];\n",
        'forms/searched.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\n\nreturn Select::make('assignee')\n    ->searchable()\n    ->getSearchResultsUsing(fn(string \$search): array => ['grace-hopper' => \"Grace Hopper ({\$search})\"]);\n",
    ]);

    $this->host = fn(bool $submit) => $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/validated', 'key' => 'docs_page_1', 'submit' => $submit]);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('rejects an empty name on submit', function (): void {
    ($this->host)(true)
        ->call('submit')
        ->assertHasFormErrors(['name']);
});

it('rejects a name under its minimum length', function (): void {
    ($this->host)(true)
        ->fillForm(['name' => 'Al'])
        ->call('submit')
        ->assertHasFormErrors(['name']);
});

it('accepts a valid name on submit', function (): void {
    ($this->host)(true)
        ->fillForm(['name' => 'Ada Lovelace'])
        ->call('submit')
        ->assertHasNoFormErrors();
});

it('keeps the error of a field still invalid on the request after a failed submit', function (): void {
    ($this->host)(true)
        ->call('submit')
        ->set('data.city', 'Paris')
        ->assertHasFormErrors(['name']);
});

it('answers a field method the browser calls by the field key, which starts with the example key', function (): void {
    $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/searched', 'key' => 'docs_page_1'])
        ->call('callSchemaComponentMethod', ['componentKey' => 'docs_page_1.assignee', 'method' => 'getSearchResultsForJs', 'arguments' => ['search' => 'gr']]);

    expect($this->dispatchedBrowserEvents($tester, 'sy:schema-component-method-result'))->toBe([
        ['componentKey' => 'docs_page_1.assignee', 'method' => 'getSearchResultsForJs', 'fileKey' => null, 'result' => [['label' => 'Grace Hopper (gr)', 'value' => 'grace-hopper', 'isDisabled' => false]]],
    ]);
});

it('hands the browser a state path for every field, since a live root only sets a model it was rendered with', function (): void {
    $props = new Crawler((string) ($this->host)(true)->render())->filter('[data-live-props-value]')->attr('data-live-props-value');

    expect(json_decode((string) $props, true, flags: JSON_THROW_ON_ERROR)['data'])->toHaveKey('name');
});

it('keys the fields by the example key, so two examples on a page share no id', function (): void {
    $crawler = new Crawler((string) ($this->host)(true)->render());

    expect($crawler->filter('input[id="docs_page_1.name"]')->count())->toBe(1);
});

it('shows the submit button only when the example asks for it, in the row docs.css spaces from the form', function (bool $submit): void {
    $html = (string) ($this->host)($submit)->render();

    expect(new Crawler($html)->filter('.sy-docs-submit > button[data-live-action-param="submit"]')->count())->toBe($submit ? 1 : 0)
        ->and(new Crawler($html)->filter('button[data-live-action-param="submit"]')->count())->toBe($submit ? 1 : 0);
})->with([true, false]);

it('refuses a forged example that names a file outside the source root', function (): void {
    new Filesystem()->dumpFile(WorkerDirectory::path() . '/website/schema-example/outside.php', "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('outside');\n");

    expect(fn() => $this->createLiveComponent('Docs:SchemaExample', ['example' => '../outside', 'key' => 'docs_page_1'])->render())
        ->toThrow(BadRequestHttpException::class);
});
