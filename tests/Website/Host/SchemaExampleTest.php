<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/schema-example', [
        'forms/validated.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('name')->required()->minLength(3),\n    TextInput::make('city')->live(),\n];\n",
        'forms/actions.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Schemas\\State\\Set;\n\nreturn TextInput::make('code')\n    ->hintActions([\n        Action::make('generate')\n            ->action(fn(Set \$set) => \$set('code', 'ABC-123')),\n        Action::make('explain')\n            ->modalHeading('Explain the code')\n            ->schema([TextInput::make('note')->required()])\n            ->action(fn(array \$data, Set \$set) => \$set('code', \$data['note'])),\n    ]);\n",
        'forms/upload.php' => "<?php\n\nuse Sylament\\Forms\\Components\\FileUpload;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('title')->required(),\n    FileUpload::make('attachment'),\n];\n",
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

describe('the state a valid submit prints', function (): void {
    it('prints the state of the form under "Your code receives"', function (): void {
        $crawler = ($this->host)(true)
            ->fillForm(['name' => 'Ada Lovelace'])
            ->call('submit')
            ->render()
            ->crawler();

        expect($crawler->filter('.sy-docs-state > p')->text())->toBe('Your code receives')
            ->and($crawler->filter('.sy-docs-state > pre')->text(normalizeWhitespace: false))->toBe("[\n    'name' => 'Ada Lovelace',\n    'city' => null,\n]");
    });

    it('prints no state after a failed submit', function (): void {
        $crawler = ($this->host)(true)
            ->call('submit')
            ->render()
            ->crawler();

        expect($crawler->filter('.sy-docs-state')->count())->toBe(1)
            ->and($crawler->filter('.sy-docs-state > pre')->count())->toBe(0);
    });

    it('prints no state on the request after a valid submit', function (): void {
        $crawler = ($this->host)(true)
            ->fillForm(['name' => 'Ada Lovelace'])
            ->call('submit')
            ->set('data.city', 'Paris')
            ->render()
            ->crawler();

        expect($crawler->filter('.sy-docs-state > pre')->count())->toBe(0);
    });

    it('escapes markup the browser wrote into the state', function (): void {
        $rendered = ($this->host)(true)
            ->fillForm(['name' => '<b>Ada</b>'])
            ->call('submit')
            ->render();

        expect($rendered->crawler()->filter('.sy-docs-state > pre')->text())->toContain("'name' => '<b>Ada</b>'")
            ->and($rendered->crawler()->filter('.sy-docs-state b')->count())->toBe(0);
    });

    it('only validates a form holding a file upload, whose state would store the upload', function (): void {
        $crawler = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/upload', 'key' => 'docs_page_1', 'submit' => true])
            ->fillForm(['title' => 'Invoice'])
            ->call('submit')
            ->assertHasNoFormErrors()
            ->render()
            ->crawler();

        expect($crawler->filter('.sy-docs-state')->count())->toBe(1)
            ->and($crawler->filter('.sy-docs-state > pre')->count())->toBe(0);
    });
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

describe('a field action', function (): void {
    beforeEach(function (): void {
        $this->actionHost = fn() => $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/actions', 'key' => 'docs_page_1']);
    });

    it('runs its closure when the browser mounts it by the field key', function (): void {
        ($this->actionHost)()
            ->callAction(TestAction::make('generate')->schemaComponent('code', schema: 'docs_page_1'))
            ->assertFormSet(['code' => 'ABC-123']);
    });

    it('opens its modal on the page and runs with the modal fields, keeping them apart from the form', function (): void {
        $tester = ($this->actionHost)()
            ->mountAction(TestAction::make('explain')->schemaComponent('code', schema: 'docs_page_1'));

        expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, 'Explain the code')
            ->toContainElement(SupportSelectors::OPEN_MODAL . ' input[id="mountedActionSchema0.note"]');

        $tester->fillForm(['note' => 'Printed on the label'])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertFormSet(['code' => 'Printed on the label']);
    });
});

it('hands the browser a state path for every field, since a live root only sets a model it was rendered with', function (): void {
    $props = new Crawler((string) ($this->host)(true)->render())->filter('[data-live-props-value]')->attr('data-live-props-value');

    expect(json_decode((string) $props, true, flags: JSON_THROW_ON_ERROR)['data'])->toHaveKey('name');
});

it('keys the fields by the example key, so two examples on a page share no id', function (): void {
    $crawler = new Crawler((string) ($this->host)(true)->render());

    expect($crawler->filter('input[id="docs_page_1.name"]')->count())->toBe(1);
});

it('shows the submit button and the region its state prints in only when the example asks for it, the button in the row docs.css spaces from the form', function (bool $submit): void {
    $html = (string) ($this->host)($submit)->render();

    expect(new Crawler($html)->filter('.sy-docs-submit > button[data-live-action-param="submit"]')->count())->toBe($submit ? 1 : 0)
        ->and(new Crawler($html)->filter('button[data-live-action-param="submit"]')->count())->toBe($submit ? 1 : 0)
        ->and(new Crawler($html)->filter('.sy-docs-state[aria-live="polite"]')->count())->toBe($submit ? 1 : 0);
})->with([true, false]);

it('refuses a forged example that names a file outside the source root', function (): void {
    new Filesystem()->dumpFile(WorkerDirectory::path() . '/website/schema-example/outside.php', "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('outside');\n");

    expect(fn() => $this->createLiveComponent('Docs:SchemaExample', ['example' => '../outside', 'key' => 'docs_page_1'])->render())
        ->toThrow(BadRequestHttpException::class);
});
