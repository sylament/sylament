<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleLoader;
use Sylament\Website\Example\ExampleRenderer;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/schema-example', [
        'forms/validated.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('name')->required()->minLength(3),\n    TextInput::make('city')->live(),\n];\n",
        'forms/actions.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Schemas\\State\\Set;\n\nreturn TextInput::make('code')\n    ->hintActions([\n        Action::make('generate')\n            ->action(fn(Set \$set) => \$set('code', 'ABC-123')),\n        Action::make('explain')\n            ->modalHeading('Explain the code')\n            ->schema([TextInput::make('note')->required()])\n            ->action(fn(array \$data, Set \$set) => \$set('code', \$data['note'])),\n    ]);\n",
        'forms/upload.php' => "<?php\n\nuse Sylament\\Forms\\Components\\FileUpload;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('title')->required(),\n    FileUpload::make('attachment'),\n];\n",
        'forms/upload-nested.php' => "<?php\n\nuse Sylament\\Forms\\Components\\FileUpload;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Schemas\\Components\\Section;\n\nreturn [\n    TextInput::make('title')->required(),\n    Section::make('Files')\n        ->components([\n            FileUpload::make('attachment'),\n        ]),\n];\n",
        'forms/author.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->searchable()\n    ->preload();\n",
        'forms/create-option.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n        TextInput::make('email')->email()->required(),\n    ]);\n",
        'forms/tag.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('tags')\n    ->multiple()\n    ->relationship('tags', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n    ]);\n",
        'infolists/title.php' => "<?php\n\nuse Sylament\\Infolists\\Components\\TextEntry;\n\nreturn TextEntry::make('title');\n",
        'infolists/nested.php' => "<?php\n\nuse Sylament\\Infolists\\Components\\TextEntry;\nuse Sylament\\Schemas\\Components\\Section;\n\nreturn Section::make('Post')\n    ->components([\n        TextEntry::make('title'),\n    ]);\n",
        'infolists/chosen.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Infolists\\Components\\TextEntry;\nuse Sylament\\Schemas\\Components\\Section;\nuse Sylament\\Schemas\\State\\Get;\n\nreturn [\n    Select::make('kind')\n        ->options(['a' => 'A', 'b' => 'B'])\n        ->default('a')\n        ->live(),\n    Section::make('Post')\n        ->components(fn (Get \$get): array => \$get('kind') === 'a' ? [TextEntry::make('title')] : []),\n];\n",
        'infolists/modal.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Infolists\\Components\\TextEntry;\nuse Sylament\\Schemas\\Components\\Actions;\n\nreturn Actions::make([\n    Action::make('view')\n        ->schema([TextEntry::make('title')]),\n]);\n",
        'forms/matched.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Schemas\\Components\\Section;\nuse Sylament\\Schemas\\State\\Get;\n\nreturn [\n    Select::make('kind')\n        ->options(['a' => 'A', 'b' => 'B'])\n        ->default('a')\n        ->live(),\n    Section::make('Post')\n        ->components(fn (Get \$get): array => match (\$get('kind')) {\n            'a' => [TextInput::make('slug')],\n            'b' => [],\n        }),\n];\n",
        'forms/bound.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('title')\n    ->hint(fn(?object \$record): string => \$record === null ? 'No record yet' : 'A stored record');\n",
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

    it('only validates a form whose file upload sits in a section', function (): void {
        $crawler = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/upload-nested', 'key' => 'docs_page_1', 'submit' => true])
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

describe('a record or resource example', function (): void {
    beforeEach(function (): void {
        $this->authorOptions = static fn(string $html): array => array_column(new Crawler($html)->filter('option[value]:not([value=""])')->each(static fn(Crawler $option): array => [(string) $option->attr('value'), $option->text()]), 1, 0);
    });

    it('binds a record example to its fixture entity', function (): void {
        $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post']);

        expect(($this->authorOptions)((string) $tester->render()))->toBe(['1' => 'Ada Lovelace', '3' => 'Alan Turing', '2' => 'Grace Hopper', '4' => 'Katherine Johnson']);

        $tester->call('callSchemaComponentMethod', ['componentKey' => 'docs_page_1.author', 'method' => 'getSearchResultsForJs', 'arguments' => ['search' => 'gr']]);

        expect($this->dispatchedBrowserEvents($tester, 'sy:schema-component-method-result')[0]['result'])->toBe([
            ['label' => 'Grace Hopper', 'value' => '2', 'isDisabled' => false],
        ]);
    });

    it("shows the first record's values in a record example that holds an entry, compiled and live, and keeps them out of the props", function (string $example): void {
        $loaded = $this::getContainer()->get(ExampleLoader::class)->load($this::getContainer()->getParameter('sylament_docs.source_root'), $example, 'infolists.md', 1);
        $compiled = (string) $this::getContainer()->get(ExampleRenderer::class)->render($loaded, 'docs_page_1', record: 'Post')->html;

        // The live request a browser sends, with the compiled page's signed props: the UX tester would mount in the
        // test process first, whose query leaves the database open for its request.
        $root = new Crawler($compiled)->filter('[data-live-props-value]');
        $client = $this::getContainer()->get('test.client');
        $client->request('POST', (string) $root->attr('data-live-url-value'), ['data' => json_encode(['props' => json_decode((string) $root->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR)], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);
        $live = (string) $client->getResponse()->getContent();

        foreach ([$compiled, $live] as $html) {
            $crawler = new Crawler($html);

            expect($crawler->filter('[role="definition"]')->text())->toBe('Getting started with Symfony')
                ->and($crawler->filter('[data-live-props-value]')->attr('data-live-props-value'))->not->toContain('Getting started');
        }
    })->with(['infolists/title', 'infolists/nested', 'infolists/chosen']);

    it("shows the first record's value in the entry of an action's modal", function (): void {
        $loaded = $this::getContainer()->get(ExampleLoader::class)->load($this::getContainer()->getParameter('sylament_docs.source_root'), 'infolists/modal', 'infolists.md', 1);
        $compiled = new Crawler((string) $this::getContainer()->get(ExampleRenderer::class)->render($loaded, 'docs_page_1', record: 'Post')->html);

        // The click a browser sends, for the reason the case above gives.
        $root = $compiled->filter('[data-live-props-value]');
        $button = $compiled->filter('[data-live-name-param="view"]');
        $client = $this::getContainer()->get('test.client');
        $client->request('POST', $root->attr('data-live-url-value') . '/mountAction', ['data' => json_encode([
            'props' => json_decode((string) $root->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR),
            'args' => ['name' => 'view', 'context' => json_decode((string) $button->attr('data-live-context-param'), true, flags: JSON_THROW_ON_ERROR)],
        ], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);

        expect(new Crawler((string) $client->getResponse()->getContent())->filter('[role="definition"]')->text())->toBe('Getting started with Symfony');
    });

    it('compiles a form without an entry whose closure needs the filled state', function (): void {
        $example = $this::getContainer()->get(ExampleLoader::class)->load($this::getContainer()->getParameter('sylament_docs.source_root'), 'forms/matched', 'forms.md', 1);
        $compiled = (string) $this::getContainer()->get(ExampleRenderer::class)->render($example, 'docs_page_1', record: 'Post')->html;

        expect(new Crawler($compiled)->filter('[id="docs_page_1.slug"]'))->toHaveCount(1);
    });

    it('binds a record example without an entry to the class alone, as a form that creates one is', function (): void {
        $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/bound', 'key' => 'docs_page_1', 'record' => 'Post']);

        expect((string) $tester->render())->toContain('No record yet');
    });

    it('refuses a record that names no fixture entity with a client error', function (): void {
        expect(fn() => $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Nope'])->render())
            ->toThrow(BadRequestHttpException::class);
    });

    it('lists the same option values compiled and live', function (): void {
        $example = $this::getContainer()->get(ExampleLoader::class)->load($this::getContainer()->getParameter('sylament_docs.source_root'), 'forms/author', 'forms.md', 1);
        $compiled = $this::getContainer()->get(ExampleRenderer::class)->render($example, 'docs_page_1', record: 'Post');

        $live = (string) $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'])
            ->refresh()
            ->render();

        expect(($this->authorOptions)((string) $compiled->html))->toBe(['1' => 'Ada Lovelace', '3' => 'Alan Turing', '2' => 'Grace Hopper', '4' => 'Katherine Johnson'])
            ->and(($this->authorOptions)($live))->toBe(($this->authorOptions)((string) $compiled->html));
    });

    it("renders a resource example's form with its constructor services", function (): void {
        DocsKernel::useSource(WorkerDirectory::path() . '/website/schema-example-resource', [
            'fixtures/Roster/SchemaExampleTestRoster.php' => "<?php\n\nnamespace App\\Roster;\n\nfinal class SchemaExampleTestRoster\n{\n    /**\n     * @return array<string, string>\n     */\n    public function search(string \$search): array\n    {\n        return array_filter(['grace' => 'Grace Hopper', 'alan' => 'Alan Turing'], static fn(string \$name): bool => str_contains(mb_strtolower(\$name), mb_strtolower(\$search)));\n    }\n}\n",
            'forms/editor.php' => "<?php\n\nnamespace App\\Sylament\\Resources\\Authors;\n\nuse App\\Entity\\Author;\nuse App\\Roster\\SchemaExampleTestRoster;\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Panels\\Resources\\Resource;\nuse Sylament\\Schemas\\Schema;\n\nfinal class SchemaExampleTestAuthorResource extends Resource\n{\n    protected static ?string \$recordClass = Author::class;\n\n    public function __construct(\n        private readonly SchemaExampleTestRoster \$roster,\n    ) {}\n\n    public function form(Schema \$schema): Schema\n    {\n        return \$schema\n            ->components([\n                Select::make('editor')\n                    ->searchable()\n                    ->getSearchResultsUsing(fn(string \$search): array => \$this->roster->search(\$search)),\n            ]);\n    }\n}\n\nreturn SchemaExampleTestAuthorResource::class;\n",
        ]);

        $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/editor', 'key' => 'docs_page_1']);

        expect($tester->render()->crawler()->filter('[id="docs_page_1.editor"]')->count())->toBe(1);

        $tester->call('callSchemaComponentMethod', ['componentKey' => 'docs_page_1.editor', 'method' => 'getSearchResultsForJs', 'arguments' => ['search' => 'gr']]);

        expect($this->dispatchedBrowserEvents($tester, 'sy:schema-component-method-result')[0]['result'])->toBe([
            ['label' => 'Grace Hopper', 'value' => 'grace', 'isDisabled' => false],
        ]);
    });

    it('refuses a record on a resource example, which binds its own, with a client error', function (): void {
        DocsKernel::useSource(WorkerDirectory::path() . '/website/schema-example-recorded-resource', [
            'forms/recorded.php' => "<?php\n\nnamespace App\\Sylament\\Resources\\Authors;\n\nuse App\\Entity\\Author;\nuse Sylament\\Forms\\Components\\TextInput;\nuse Sylament\\Panels\\Resources\\Resource;\nuse Sylament\\Schemas\\Schema;\n\nfinal class SchemaExampleTestRecordedResource extends Resource\n{\n    protected static ?string \$recordClass = Author::class;\n\n    public function form(Schema \$schema): Schema\n    {\n        return \$schema\n            ->components([\n                TextInput::make('name'),\n            ]);\n    }\n}\n\nreturn SchemaExampleTestRecordedResource::class;\n",
        ]);

        expect(fn() => $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/recorded', 'key' => 'docs_page_1', 'record' => 'Post'])->render())
            ->toThrow(BadRequestHttpException::class, 'A resource example binds its own record.');
    });
});

it("answers the smoke's create-option requests", function (): void {
    // The two payloads bin/smoke sends, raw as the testing API's hydrating helpers cannot drive a
    // database-backed host: the mount names the action and the field's context, the call carries the
    // modal's data and the props the mount returned.
    //
    // Known gap: the smoke posts them as a raw `multipart/form-data` body whose `data` field holds the
    // JSON, and this case posts the same JSON as a `data` parameter, since PHP's SAPI decodes a multipart
    // body into `$_POST` and the kernel client builds its `Request` without it, so no in-process request
    // can carry the wire encoding. Only a served kernel on a real port sees it: the `bin/smoke` cases
    // of `ServedKernelTest` run the script itself against one.
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/create-option', 'key' => 'docs_page_1', 'record' => 'Post'], client: $client);
    $tester->render();

    $mounted = $tester->call('mountAction', ['name' => 'createOption', 'arguments' => [], 'context' => ['schemaComponent' => 'docs_page_1.author']]);
    $created = $mounted
        ->set('mountedActionsData.0', ['name' => 'Smoke Author', 'email' => 'smoke@example.com'])
        ->call('callMountedAction', ['arguments' => []]);

    expect((string) $created->render())->toContain('Smoke Author')
        ->and((string) $created->refresh()->render())->toContain('Smoke Author');
});

it('answers a duplicate of a unique column with the field message, not a database error', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/tag', 'key' => 'docs_page_1', 'record' => 'Post'], client: $client);
    $tester->render();

    $html = (string) $tester
        ->call('mountAction', ['name' => 'createOption', 'context' => ['schemaComponent' => 'docs_page_1.tags']])
        ->set('mountedActionsData.0', ['name' => 'php'])
        ->call('callMountedAction')
        ->render();

    expect($html)->toContain('This value is already used.');
});
