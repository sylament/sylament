<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureDatabase;
use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Http\RenderedHttpExceptionSubscriber;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Error\RuntimeError;
use Twig\Runtime\EscaperRuntime;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/rendered-http-exception';

    DocsKernel::useSource($this->directory, [
        'forms/author.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n        TextInput::make('email')->required(),\n    ]);\n",
        'tables/posts.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('title'),\n    ]);\n",
    ]);

    $_SERVER['APP_SECRET'] = 'rendered-http-exception-test';

    // Props signed by UX's own hydrator in the docs kernel, which shares the served kernel's
    // secret. Its first dehydration builds the host's schema or table, which a prop in `$forged`
    // then leaves alone.
    $this->props = function (array $props, array $writes = [], array $forged = [], string $host = 'Docs:SchemaExample'): array {
        $container = $this::getContainer();
        $component = $container->get('ux.twig_component.component_factory')->get($host);
        $dehydrate = static fn(): array => $container->get('ux.live_component.component_hydrator')->dehydrate(
            $component,
            new ComponentAttributes(['id' => 'docs_page_1'], $container->get('twig')->getRuntime(EscaperRuntime::class)),
            $container->get('ux.live_component.metadata_factory')->getMetadata($host),
        )->getProps();

        foreach ($props as $name => $value) {
            $component->{$name} = $value;
        }

        $container->get(FixtureDatabase::class)->receiveWrites($writes);
        $dehydrate();

        foreach ($forged as $name => $value) {
            $component->{$name} = $value;
        }

        return $dehydrate();
    };

    // A live request on a served kernel of its own, debug off as it serves: `$action` runs on the
    // host, and `$updated` holds the models the browser changed.
    $this->reRender = function (array $props, string $host = 'Docs:SchemaExample', ?string $action = null, array $updated = [], array $args = []): Response {
        // Each served request runs in a process of its own: the class loader forgets the example's
        // value, which holds the services of the kernel that built it, so this kernel builds its own.
        ExampleClassLoader::reset();
        ExampleClassLoader::register("{$this->directory}/source");

        $kernel = DocsKernel::served();

        try {
            return $kernel->handle(Request::create(
                "/_components/{$host}" . ($action === null ? '' : "/{$action}"),
                'POST',
                ['data' => json_encode(['props' => $props, 'updated' => (object) $updated, 'args' => (object) $args], JSON_THROW_ON_ERROR)],
                server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
            ));
        } finally {
            $kernel->shutdown();
        }
    };

    $this->propsOf = static fn(Response $response): array => json_decode((string) new Crawler((string) $response->getContent())->filter('[data-live-props-value]')->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);

    $this->staleLog = [
        ['INSERT INTO Author (name, email, nickname) VALUES (?, ?, ?)', [1 => ['Mary Somerville', 'STRING'], 2 => ['mary@example.com', 'STRING'], 3 => ['Mary', 'STRING']]],
    ];

    // What the reader sees: the page names the one way out, and nothing of the exception.
    $this->assertReload = static function (Response $response, int $status): void {
        expect($response->getStatusCode())->toBe($status)
            ->and(new Crawler((string) $response->getContent())->filter('body')->text())->toBe('Reload the page to start again.');
    };
});

afterEach(function (): void {
    unset($_SERVER['APP_SECRET']);
    DocsKernel::restore();
});

it('answers a stale preview whose replayed log names a column the schema lacks with 400', function (): void {
    ($this->assertReload)(($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], writes: $this->staleLog)), 400);
});

it('answers a stale table preview, whose rows replay the log as its template renders, with 400', function (): void {
    ($this->assertReload)(($this->reRender)(($this->props)(['example' => 'tables/posts', 'record' => 'Post'], writes: $this->staleLog, host: 'Docs:TableExample'), host: 'Docs:TableExample'), 400);
});

it('answers a live re-render whose record names no fixture entity with 400', function (): void {
    ($this->assertReload)(($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], forged: ['record' => 'Nope'])), 400);
});

it('answers the write that would take the log past its limit with 413', function (): void {
    $name = str_repeat('a', FixtureDatabase::LOG_LIMIT - 200);
    $props = ($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], writes: [
        ['INSERT INTO Author (name, email, editor) VALUES (?, ?, ?)', [1 => [$name, 'STRING'], 2 => ['ada@example.com', 'STRING'], 3 => [null, 'NULL']]],
    ]);

    $mounted = ($this->reRender)($props, action: 'mountAction', args: ['name' => 'createOption', 'context' => ['schemaComponent' => 'docs_page_1.author']]);

    expect($mounted->getStatusCode())->toBe(200);

    ($this->assertReload)(($this->reRender)(($this->propsOf)($mounted), action: 'callMountedAction', updated: ['mountedActionsData.0' => ['name' => 'Mary Somerville', 'email' => 'mary@example.com']], args: ['arguments' => []]), 413);
});

it('answers a re-render whose log replays with 200, so the 400s above are the failures', function (): void {
    $response = ($this->reRender)(($this->props)(['example' => 'forms/author', 'key' => 'docs_page_1', 'record' => 'Post'], writes: [
        ['INSERT INTO Author (name, email, editor) VALUES (?, ?, ?)', [1 => ['Mary Somerville', 'STRING'], 2 => ['mary@example.com', 'STRING'], 3 => [null, 'NULL']]],
    ]));

    expect($response->getStatusCode())->toBe(200)
        ->and(new Crawler((string) $response->getContent())->filter('option')->each(static fn(Crawler $option): string => $option->text()))->toContain('Mary Somerville');
});

it('leaves a server error Twig wrapped to the error listener', function (): void {
    $event = new ExceptionEvent($this::getContainer()->get('kernel'), Request::create('/'), HttpKernelInterface::MAIN_REQUEST, new RuntimeError('A template failed.', previous: new HttpException(500)));

    new RenderedHttpExceptionSubscriber()->onKernelException($event);

    expect($event->getThrowable())->toBeInstanceOf(RuntimeError::class);
});
