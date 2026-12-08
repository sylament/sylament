<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleLoader;
use Sylament\Website\Example\ExampleRenderer;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/example-renderer', [
        'forms/author.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n        TextInput::make('email')->email()->required(),\n    ]);\n",
    ]);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('starts each compiled example from the seed', function (): void {
    $root = $this::getContainer()->getParameter('sylament_docs.source_root');
    $loader = $this::getContainer()->get(ExampleLoader::class);
    $renderer = $this::getContainer()->get(ExampleRenderer::class);
    $authorNames = static fn(string $html): array => new Crawler($html)->filter('option[value]:not([value=""])')->each(static fn(Crawler $option): string => $option->text());

    $first = $renderer->render($loader->load($root, 'forms/author', 'forms.md', 1), 'docs_page_1', record: 'Post');

    // A write in the kernel the compile renders in, which a mount would otherwise sign into the next example's props.
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();
    $this->createLiveComponent('Docs:SchemaExample', ['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], client: $client)
        ->call('mountAction', ['name' => 'createOption', 'context' => ['schemaComponent' => 'docs_page_1.author']])
        ->set('mountedActionsData.0', ['name' => 'Mary Somerville', 'email' => 'mary@example.com'])
        ->call('callMountedAction');

    $second = $renderer->render($loader->load($root, 'forms/author', 'forms.md', 2), 'docs_page_2', record: 'Post');

    expect($authorNames((string) $first->html))->toBe(['Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Katherine Johnson'])
        ->and($authorNames((string) $second->html))->toBe(['Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Katherine Johnson']);
});
