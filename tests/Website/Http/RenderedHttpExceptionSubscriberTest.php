<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureDatabase;
use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Kernel;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Runtime\EscaperRuntime;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/rendered-http-exception';

    DocsKernel::useSource($this->directory, [
        'forms/author.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\n\nreturn Select::make('author')\n    ->relationship('author', 'name');\n",
    ]);

    $_SERVER['APP_SECRET'] = 'rendered-http-exception-test';

    // Props signed by UX's own hydrator in the docs kernel, which shares the served kernel's
    // secret. Its first dehydration builds the host's schema, which a prop in `$forged` then leaves
    // alone; the class loader then forgets the example's value, which holds the docs kernel's
    // services, so the served kernel builds it with its own.
    $this->props = function (array $props, array $writes = [], array $forged = []): array {
        $container = $this::getContainer();
        $component = $container->get('ux.twig_component.component_factory')->get('Docs:SchemaExample');
        $dehydrate = static fn(): array => $container->get('ux.live_component.component_hydrator')->dehydrate(
            $component,
            new ComponentAttributes(['id' => 'docs_page_1'], $container->get('twig')->getRuntime(EscaperRuntime::class)),
            $container->get('ux.live_component.metadata_factory')->getMetadata('Docs:SchemaExample'),
        )->getProps();

        foreach ($props as $name => $value) {
            $component->{$name} = $value;
        }

        $container->get(FixtureDatabase::class)->receiveWrites($writes);
        $dehydrate();

        foreach ($forged as $name => $value) {
            $component->{$name} = $value;
        }

        $signed = $dehydrate();

        ExampleClassLoader::reset();
        ExampleClassLoader::register("{$this->directory}/source");

        return $signed;
    };

    // A live re-render on the served kernel, with debug on so its error response names the exception it answers for.
    $this->reRender = function (array $props): Response {
        $kernel = new Kernel("{$this->directory}/source", 'prod', true);

        try {
            return $kernel->handle(Request::create(
                '/_components/Docs:SchemaExample',
                'POST',
                ['data' => json_encode(['props' => $props], JSON_THROW_ON_ERROR)],
                server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
            ));
        } finally {
            $kernel->shutdown();
        }
    };
});

afterEach(function (): void {
    unset($_SERVER['APP_SECRET']);
    DocsKernel::restore();
});

it('answers a stale preview whose replayed log names a column the schema lacks with 400', function (): void {
    $response = ($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], writes: [
        ['INSERT INTO Author (name, email, nickname) VALUES (?, ?, ?)', [1 => ['Mary Somerville', 'STRING'], 2 => ['mary@example.com', 'STRING'], 3 => ['Mary', 'STRING']]],
    ]));

    expect($response->getStatusCode())->toBe(400)
        ->and((string) $response->getContent())->toContain('Reload the page to start again.');
});

it('answers a live re-render whose record names no fixture entity with 400', function (): void {
    $response = ($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], forged: ['record' => 'Nope']));

    expect($response->getStatusCode())->toBe(400)
        ->and((string) $response->getContent())->toContain('The record names no fixture entity.');
});

it('answers a re-render whose log replays with 200, so the 400s above are the failures', function (): void {
    $response = ($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], writes: [
        ['INSERT INTO Author (name, email, editor) VALUES (?, ?, ?)', [1 => ['Mary Somerville', 'STRING'], 2 => ['mary@example.com', 'STRING'], 3 => [null, 'NULL']]],
    ]));

    expect($response->getStatusCode())->toBe(200)
        ->and(new Crawler((string) $response->getContent())->filter('option')->each(static fn(Crawler $option): string => $option->text()))->toContain('Mary Somerville');
});
