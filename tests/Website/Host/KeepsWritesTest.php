<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/keeps-writes', [
        'forms/author.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n        TextInput::make('email')->email()->required(),\n    ]);\n",
        'forms/tag.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('tags')\n    ->multiple()\n    ->relationship('tags', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n    ]);\n",
    ]);

    // One kernel for every request, which resets the request's database as the next request starts:
    // the example file's components are built once per process, with the services of the container
    // that first loaded it, so a rebooted kernel would leave them on the first container's database.
    // Each host renders once before any write, so its props are the ones the compile signs.
    $this->host = function (string $key, string $example = 'forms/author'): mixed {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $tester = $this->createLiveComponent('Docs:SchemaExample', ['example' => $example, 'key' => $key, 'record' => 'Post'], client: $client);
        $tester->render();

        return $tester;
    };

    // Raw calls: the testing API resolves the mounted action on the host hydrated in the test
    // process, whose database the last request left open.
    $this->createAuthor = static fn(mixed $tester, string $key): mixed => $tester
        ->call('mountAction', ['name' => 'createOption', 'context' => ['schemaComponent' => "{$key}.author"]])
        ->set('mountedActionsData.0', ['name' => 'Mary Somerville', 'email' => 'mary@example.com'])
        ->call('callMountedAction');

    $this->authorNames = static fn(mixed $tester): array => new Crawler((string) $tester->refresh()->render())
        ->filter('option[value]:not([value=""])')
        ->each(static fn(Crawler $option): string => $option->text());
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('replays a created option in the next request and forgets it with fresh props', function (): void {
    $reloaded = ($this->host)('docs_page_1');
    $preview = ($this->createAuthor)(($this->host)('docs_page_1'), 'docs_page_1');

    expect(($this->authorNames)($preview))->toBe(['Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Katherine Johnson', 'Mary Somerville'])
        ->and(($this->authorNames)($reloaded))->toBe(['Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Katherine Johnson']);
});

it("keeps each preview's writes to itself", function (): void {
    $first = ($this->host)('docs_page_1');
    $second = ($this->host)('docs_page_2');

    ($this->createAuthor)($first, 'docs_page_1');

    expect(($this->authorNames)($first))->toContain('Mary Somerville')
        ->and(($this->authorNames)($second))->toBe(['Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Katherine Johnson']);
});

it('answers a duplicate of a unique column with the field message, not a database error', function (): void {
    $tester = ($this->host)('docs_page_1', 'forms/tag');

    $html = (string) $tester
        ->call('mountAction', ['name' => 'createOption', 'context' => ['schemaComponent' => 'docs_page_1.tags']])
        ->set('mountedActionsData.0', ['name' => 'php'])
        ->call('callMountedAction')
        ->render();

    expect($html)->toContain('This value is already used.');
});
