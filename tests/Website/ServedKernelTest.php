<?php

declare(strict_types=1);

use App\Entity\Author;
use App\Entity\Post;
use App\Entity\PostSection;
use App\Entity\PostSeo;
use App\Entity\Tag;
use App\Entity\User;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Host\ActionExample;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

$state = new ArrayObject();

afterAll(function () use ($state): void {
    foreach ($state['servers'] ?? [] as $server) {
        $server['process']->stop(0);
    }
});

// The fixture compiles once through the `docs:compile` command, as the build does, and the `prod`
// front controller then serves it from a PHP server of its own: a request, its headers and its
// cookies are then what a real one carries.
beforeEach(function () use ($state): void {
    $root = WorkerDirectory::path() . '/website/served-kernel';

    $this->root = $root;
    $this->repository = dirname(__DIR__, 2);
    $this->secret = 'served-kernel-test';

    $this->compiled = function () use ($state, $root): string {
        if (isset($state['build'])) {
            return $state['build'];
        }

        $filesystem = new Filesystem();
        $filesystem->remove($root);

        foreach ([
            ...DocsKernel::fixtures(),
            'index.md' => "---\ntitle: Sylament\ndescription: A page.\n---\n\n<Example name=\"x/notify\" />\n\n<Example name=\"x/save\" />\n\n<Example name=\"x/settings\" />\n\n<Example name=\"forms/select/create-option-form\" record=\"Post\" />\n\n<Example name=\"x/posts\" page=\"edit\" />\n",
            'navigation.yaml' => "- index\n",
            'x/notify.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Notifications\\Notification;\n\nreturn Action::make('notify')->action(fn () => Notification::make()->title('Done')->send());\n",
            'x/save.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Notifications\\Notification;\n\nreturn Action::make('save')->action(fn () => Notification::make()->title('Saved')->send())->successRedirectUrl('/docs/');\n",
            'forms/select/create-option-form.php' => "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->createOptionForm([\n        TextInput::make('name')->required(),\n        TextInput::make('email')->email()->required(),\n    ]);\n",
            'x/settings.php' => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ServedKernelTestSettings extends Page\n{\n}\n\nreturn ServedKernelTestSettings::class;\n",
            'x/posts.php' => <<<'PHP'
                <?php

                use App\Entity\Post;
                use Sylament\Actions\AttachAction;
                use Sylament\Forms\Components\TextInput;
                use Sylament\Panels\Resources\Pages\EditRecord;
                use Sylament\Panels\Resources\Pages\ListRecords;
                use Sylament\Panels\Resources\RelationManagers\RelationManager;
                use Sylament\Panels\Resources\Resource;
                use Sylament\Schemas\Schema;
                use Sylament\Tables\Columns\TextColumn;
                use Sylament\Tables\Table;
                use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

                final class ServedKernelTestPostResource extends Resource
                {
                    protected static ?string $recordClass = Post::class;

                    protected static ?string $slug = 'posts';

                    public function form(Schema $schema): Schema
                    {
                        return $schema->components([TextInput::make('title')]);
                    }

                    public function getPages(): array
                    {
                        return [
                            'index' => ServedKernelTestListPosts::route('/'),
                            'edit' => ServedKernelTestEditPost::route('/{record}/edit'),
                        ];
                    }

                    public function getRelations(): array
                    {
                        return [ServedKernelTestTagsRelationManager::class];
                    }
                }

                #[AsLiveComponent]
                final class ServedKernelTestListPosts extends ListRecords
                {
                    protected static string $resource = ServedKernelTestPostResource::class;
                }

                #[AsLiveComponent]
                final class ServedKernelTestEditPost extends EditRecord
                {
                    protected static string $resource = ServedKernelTestPostResource::class;
                }

                #[AsLiveComponent]
                final class ServedKernelTestTagsRelationManager extends RelationManager
                {
                    protected static string $relationship = 'tags';

                    public function table(Table $table): Table
                    {
                        return $table
                            ->columns([TextColumn::make('name')])
                            ->headerActions([AttachAction::make()->recordTitleAttribute('name')]);
                    }
                }

                return ServedKernelTestPostResource::class;
                PHP,
        ] as $path => $contents) {
            $filesystem->dumpFile("{$root}/source/{$path}", $contents);
        }

        $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'docs:compile'], $this->repository, [
            'SYLAMENT_DOCS_SOURCE' => "{$root}/source",
            'SYLAMENT_DOCS_VAR' => "{$root}/var-compile",
            'APP_SECRET' => $this->secret,
            'APP_ENV' => false,
            'XDEBUG_MODE' => 'off',
        ]);
        $process->setTimeout(300);
        $process->run();

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

        $filesystem->dumpFile("{$root}/prepend.php", <<<'PHP'
            <?php

            register_shutdown_function(static function (): void {
                $loaded = [];

                // Classes only: the container's probe for an optional php-parser loads two of its interfaces.
                foreach (get_declared_classes() as $name) {
                    if (preg_match('/^(PhpParser|League\\\\CommonMark|Sylament\\\\Website)\\\\/', $name) === 1) {
                        $loaded[] = $name;
                    }
                }

                file_put_contents((string) getenv('SERVED_KERNEL_LOADED_LOG'), json_encode($loaded) . "\n", FILE_APPEND);
            });
            PHP);

        return $state['build'] = "{$root}/var-compile/build";
    };

    // One `prod` server per secret (`null` starts one without APP_SECRET), started on first use and
    // stopped after the file.
    $this->server = function (?string $secret) use ($state, $root): array {
        $build = ($this->compiled)();
        $servers = $state['servers'] ?? [];
        $key = $secret ?? "\0none";

        if (isset($servers[$key])) {
            return $servers[$key];
        }

        $socket = stream_socket_server('tcp://127.0.0.1:0') ?: throw new RuntimeException('No free port.');
        $port = (int) mb_substr((string) stream_socket_get_name($socket, false), mb_strrpos((string) stream_socket_get_name($socket, false), ':') + 1);
        fclose($socket);

        $name = hash('xxh3', $key);
        $var = "{$root}/var-{$name}";
        $log = "{$root}/loaded-{$name}.log";

        $process = new Process(
            [PHP_BINARY, '-d', "auto_prepend_file={$root}/prepend.php", '-S', "127.0.0.1:{$port}", '-t', 'apps/website/public', 'apps/website/public/index.php'],
            $this->repository,
            [
                'SYLAMENT_DOCS_SOURCE' => "{$root}/source",
                'SYLAMENT_DOCS_VAR' => $var,
                'SYLAMENT_DOCS_CLASS_MAP' => "{$build}/example-classes.php",
                'SERVED_KERNEL_LOADED_LOG' => $log,
                'APP_SECRET' => $secret ?? false,
                'XDEBUG_MODE' => 'off',
            ],
        );
        $process->start();

        // The server prints its address to stderr once it listens.
        for ($attempt = 0; $attempt < 300 && $process->isRunning() && ! str_contains($process->getErrorOutput(), 'started'); $attempt++) {
            usleep(100_000);
        }

        expect($process->isRunning())->toBeTrue($process->getErrorOutput());

        $servers[$key] = ['process' => $process, 'port' => $port, 'var' => $var, 'log' => $log];
        $state['servers'] = $servers;

        return $servers[$key];
    };

    /**
     * @return array{status: int, headers: list<string>, body: string}
     */
    $this->send = function (?string $secret, string $method, string $path, array $headers = [], ?string $body = null): array {
        $port = ($this->server)($secret)['port'];

        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $body ?? '',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 60,
        ]]);

        $content = file_get_contents("http://127.0.0.1:{$port}{$path}", false, $context);
        $responseHeaders = http_get_last_response_headers() ?? [];

        expect($content)->not->toBeFalse();
        preg_match('#^HTTP/\S+ (\d+)#', $responseHeaders[0] ?? '', $status);

        return ['status' => (int) ($status[1] ?? 0), 'headers' => $responseHeaders, 'body' => (string) $content];
    };

    // The request the browser's live controller sends for an action example: the props the compile
    // signed, read from the compiled page, and the action's name.
    $this->liveRequest = function (?string $secret, string $example = 'notify'): array {
        $page = (string) file_get_contents(($this->compiled)() . '/content/docs/index.md');

        preg_match_all('/data-live-name-value="Docs:ActionExample"[^>]*data-live-props-value="([^"]*)"/', $page, $matches);

        $props = array_values(array_filter(
            array_map(static fn(string $value): array => json_decode(html_entity_decode($value), true, flags: JSON_THROW_ON_ERROR), $matches[1]),
            static fn(array $props): bool => $props['example'] === "x/{$example}",
        ));

        expect($props)->toHaveCount(1);

        return ($this->send)(
            $secret,
            'POST',
            '/_components/Docs:ActionExample/mountAction',
            ['X-Requested-With: XMLHttpRequest', 'Accept: application/vnd.live-component+html', 'Content-Type: application/x-www-form-urlencoded'],
            http_build_query(['data' => json_encode([
                'props' => $props[0],
                'updated' => new stdClass(),
                'args' => ['name' => $example],
            ], JSON_THROW_ON_ERROR)]),
        );
    };

    $this->setCookies = static fn(array $response): array => array_values(array_filter(
        $response['headers'],
        static fn(string $header): bool => mb_stripos($header, 'set-cookie:') === 0,
    ));
});

it('answers a live action compiled with the same secret, without a cookie', function (): void {
    $response = ($this->liveRequest)($this->secret);

    expect($response['status'])->toBe(200);
    expect(($this->setCookies)($response))->toBe([]);

    expect(preg_match('/data-live-events-to-dispatch-value="([^"]*)"/', $response['body'], $match))->toBe(1);

    $events = json_decode(html_entity_decode($match[1]), true, flags: JSON_THROW_ON_ERROR);

    expect(array_column($events, 'event'))->toContain('sy:notification');
});

it('answers an action that sends a notification and redirects, without a cookie', function (): void {
    $response = ($this->liveRequest)($this->secret, 'save');

    expect($response['status'])->toBe(204)
        ->and(implode("\n", $response['headers']))->toContain('X-Live-Redirect')
        ->and(($this->setCookies)($response))->toBe([]);
});

it('refuses props signed with another secret', function (): void {
    $response = ($this->liveRequest)('another-secret');

    expect($response['status'])->toBeGreaterThanOrEqual(400)->toBeLessThan(500)
        ->and($response['body'])->not->toContain('Stack trace')
        ->and($response['body'])->not->toContain($this->repository)
        ->and(($this->setCookies)($response))->toBe([]);
});

it('refuses a live request without APP_SECRET, since it has no default to sign with', function (): void {
    $response = ($this->liveRequest)(null);

    expect($response['status'])->toBe(500)
        ->and($response['body'])->not->toContain('Stack trace')
        ->and($response['body'])->not->toContain($this->repository);
});

it('refuses an example outside the source root, even signed with the right secret, with a client error', function (): void {
    $page = (string) file_get_contents(($this->compiled)() . '/content/docs/index.md');

    preg_match('/data-live-name-value="Docs:ActionExample"[^>]*data-live-props-value="([^"]*)"/', $page, $match);

    $props = json_decode(html_entity_decode($match[1]), true, flags: JSON_THROW_ON_ERROR);
    unset($props['@checksum']);
    $props['example'] = '../outside';

    // UX's checksum: the HMAC of the component's name, its slot and the key-sorted props.
    $sort = static function (array &$data) use (&$sort): void {
        foreach ($data as &$value) {
            if (is_array($value)) {
                $sort($value);
            }
        }

        ksort($data);
    };
    $sort($props);
    $sign = function (array $props) use ($sort): array {
        unset($props['@checksum']);
        $sort($props);
        $props['@checksum'] = base64_encode(hash_hmac('sha256', "Docs:ActionExample\0props\0" . json_encode($props, JSON_THROW_ON_ERROR), $this->secret, true));

        return $props;
    };
    $headers = ['X-Requested-With: XMLHttpRequest', 'Accept: application/vnd.live-component+html', 'Content-Type: application/x-www-form-urlencoded'];
    $post = fn(array $props): array => ($this->send)(
        $this->secret,
        'POST',
        '/_components/Docs:ActionExample/mountAction',
        $headers,
        http_build_query(['data' => json_encode(['props' => $props, 'updated' => new stdClass(), 'args' => ['name' => 'outside']], JSON_THROW_ON_ERROR)]),
    );

    // The control: the same signing accepts the props the page carries, so the 400 below is the containment's.
    $genuine = json_decode(html_entity_decode($match[1]), true, flags: JSON_THROW_ON_ERROR);

    expect($post($sign($genuine))['status'])->toBe(200);

    $props = $sign($props);

    new Filesystem()->dumpFile("{$this->root}/outside.php", "<?php\n\nuse Sylament\\Actions\\Action;\n\nreturn Action::make('outside');\n");

    $response = $post($props);

    expect($response['status'])->toBe(400)
        ->and($response['body'])->not->toContain('Stack trace')
        ->and($response['body'])->not->toContain($this->repository);
});

it('answers a malformed live request with a client error and no stack trace', function (): void {
    $response = ($this->send)(
        $this->secret,
        'POST',
        '/_components/Docs:ActionExample/mountAction',
        ['X-Requested-With: XMLHttpRequest', 'Accept: application/vnd.live-component+html', 'Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['data' => '{broken']),
    );

    expect($response['status'])->toBeGreaterThanOrEqual(400)->toBeLessThan(500)
        ->and($response['body'])->not->toContain('Stack trace')
        ->and($response['body'])->not->toContain($this->repository);
});

it('answers 404 for a path outside its routes', function (string $path): void {
    expect(($this->send)($this->secret, 'GET', $path)['status'])->toBe(404);
})->with(['/index.php/anything', '/_profiler', '/_profiler/latest', '/_wdt/x', '/_error/404', '/']);

it('answers its health route', function (): void {
    $response = ($this->send)($this->secret, 'GET', '/health');

    expect($response['status'])->toBe(200)
        ->and($response['body'])->toBe('ok');
});

it('serves a page example through its panel, without a cookie', function (): void {
    $response = ($this->send)($this->secret, 'GET', '/docs-preview/x/settings/served-kernel-test-settings');

    expect($response['status'])->toBe(200)
        ->and(($this->setCookies)($response))->toBe([]);
});

it("serves a framed resource's record page and its relation manager through the example's own panel, without a cookie", function (): void {
    $response = ($this->send)($this->secret, 'GET', '/docs-preview/x/posts/posts/1/edit');
    $names = new Crawler($response['body'])->filter('[data-live-name-value="ServedKernelTestTagsRelationManager"] td')->each(static fn(Crawler $cell): string => $cell->text());

    expect($response['status'])->toBe(200)
        ->and($names)->toBe(['php', 'symfony'])
        ->and(($this->setCookies)($response))->toBe([]);
});

it("keeps a framed page's links, and its live re-render's, on the origin the request came through", function (): void {
    $absolute = static fn(string $html): array => array_values(array_filter(
        new Crawler($html)->filter('[href]')->each(static fn(Crawler $element): string => (string) $element->attr('href')),
        static fn(string $link): bool => preg_match('#^(https?:)?//#', $link) === 1,
    ));
    $page = ($this->send)($this->secret, 'GET', '/docs-preview/x/posts/posts/1/edit', ['X-Forwarded-Host: sylament.com']);
    $root = new Crawler($page['body'])->filter('[data-live-name-value="ServedKernelTestEditPost"]');
    $rerendered = ($this->send)(
        $this->secret,
        'POST',
        (string) $root->attr('data-live-url-value'),
        ['X-Forwarded-Host: sylament.com', 'X-Requested-With: XMLHttpRequest', 'Accept: application/vnd.live-component+html', 'Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['data' => '{"props":' . html_entity_decode((string) $root->attr('data-live-props-value'), ENT_QUOTES | ENT_HTML5) . ',"updated":{}}']),
    );

    expect($page['status'])->toBe(200)
        ->and($rerendered['status'])->toBe(200)
        ->and(new Crawler($rerendered['body'])->filter('a[href="/docs-preview/x/posts/posts"]')->count())->toBeGreaterThan(0)
        ->and($absolute($page['body']))->toBe([])
        ->and($absolute($rerendered['body']))->toBe([]);
});

it('loads no compile-only class while it answers', function (): void {
    ($this->liveRequest)($this->secret);
    ($this->send)($this->secret, 'GET', '/docs-preview/x/settings/served-kernel-test-settings');

    $lines = file(($this->server)($this->secret)['log'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

    // Every request is one PHP process: the first compiles the container, the rest answer from it.
    expect(count($lines))->toBeGreaterThanOrEqual(3);

    $loaded = [];

    foreach ($lines as $line) {
        $loaded = [...$loaded, ...json_decode($line, true, flags: JSON_THROW_ON_ERROR)];
    }

    expect($loaded)->toContain(ActionExample::class)
        ->and(array_values(array_filter($loaded, static fn(string $name): bool => preg_match('/^(PhpParser\\\\|Symfony\\\\Component\\\\Yaml\\\\|League\\\\CommonMark\\\\|Sylament\\\\Website\\\\(Command|Output|Page)\\\\|Sylament\\\\Website\\\\Example\\\\(ExampleLoader|ExampleRenderer|ShownCode)$)/', $name) === 1)))->toBe([]);
});

it('writes nothing but its cache and logs to stderr', function (): void {
    $server = ($this->server)($this->secret);

    ($this->send)($this->secret, 'GET', '/_profiler');

    $entries = array_values(array_diff(scandir($server['var']) ?: [], ['.', '..']));

    expect($entries)->toBe(['cache'])
        ->and($server['process']->getErrorOutput())->toContain('[warning]');
});

it('maps the docs fixtures through one in-memory SQLite connection', function (): void {
    $script = <<<'PHP'
        use App\Entity\Post;
        use Sylament\Website\Example\ExampleClassLoader;
        use Sylament\Website\Kernel;

        require 'vendor/autoload.php';

        $source = (string) getenv('SYLAMENT_DOCS_SOURCE');
        ExampleClassLoader::register($source);
        $kernel = new Kernel($source, 'prod', false);
        $kernel->boot();

        $manager = $kernel->getContainer()->get('doctrine')->getManagerForClass(Post::class);

        echo json_encode([
            'params' => $manager->getConnection()->getParams(),
            'known' => array_map(
                static fn ($metadata): string => $metadata->getName(),
                $manager->getMetadataFactory()->getAllMetadata(),
            ),
        ], JSON_THROW_ON_ERROR);
        PHP;

    ($this->compiled)();

    $process = new Process([PHP_BINARY, '-r', $script], $this->repository, [
        'SYLAMENT_DOCS_SOURCE' => "{$this->root}/source",
        'SYLAMENT_DOCS_VAR' => "{$this->root}/var-mapping",
        'APP_SECRET' => $this->secret,
        'XDEBUG_MODE' => 'off',
    ]);
    $process->setTimeout(300);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

    expect($result['params'])->toMatchArray(['driver' => 'pdo_sqlite', 'memory' => true])
        ->and($result['known'])->toEqualCanonicalizing([Author::class, Post::class, PostSection::class, PostSeo::class, Tag::class, User::class]);
});

describe('bin/smoke', function (): void {
    beforeEach(function (): void {
        $this->smoke = function (?string $secret, string ...$options): Process {
            $port = ($this->server)($secret)['port'];

            $process = new Process([PHP_BINARY, 'apps/website/bin/smoke', "http://127.0.0.1:{$port}", ($this->compiled)(), '--panel=/docs-preview/x/settings/served-kernel-test-settings', ...$options], $this->repository, ['XDEBUG_MODE' => 'off']);
            $process->setTimeout(120);
            $process->run();

            return $process;
        };
    });

    it('passes against a server holding the secret the pages were compiled with, checking every live root', function (): void {
        $process = ($this->smoke)($this->secret, '--health');

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
            ->and($process->getOutput())->toContain('ok    GET /health')
            ->and($process->getOutput())->toContain('ok    GET /docs-preview/x/settings/served-kernel-test-settings')
            ->and($process->getOutput())->toContain('ok    POST /_components/Docs:ActionExample (content/docs/index.md)')
            ->and($process->getOutput())->toContain('ok    POST /docs-preview/x/settings/served-kernel-test-settings/_live/ServedKernelTestSettings (public/docs-frames/index/3.html)')
            ->and($process->getOutput())->toContain('ok    POST /docs-preview/x/settings/served-kernel-test-settings/_live/SylamentPanels:LiveSidebar (public/docs-frames/index/3.html)')
            ->and($process->getOutput())->toContain('ok    POST /docs-preview/x/settings/served-kernel-test-settings/_live/SylamentPanels:LiveTopbar (public/docs-frames/index/3.html)')
            ->and($process->getOutput())->toContain('ok    POST /docs-preview/x/posts/posts/1/edit/_live/ServedKernelTestEditPost (public/docs-frames/index/5.html)')
            ->and($process->getOutput())->toContain('ok    POST /docs-preview/x/posts/posts/1/edit/_live/ServedKernelTestTagsRelationManager (public/docs-frames/index/5.html)')
            ->and($process->getOutput())->not->toMatch('#POST /_components/(ServedKernelTest|SylamentPanels:)#')
            ->and($process->getOutput())->toContain('ok    create-option (');
    });

    it('fails, naming each root, against a server holding another secret', function (): void {
        $process = ($this->smoke)('another-secret');

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('FAIL  POST /_components/Docs:ActionExample (content/docs/index.md): status 400')
            ->and($process->getErrorOutput())->toContain('checks failed');
    });

    it('fails when the build directory holds no live root', function (): void {
        $empty = "{$this->root}/empty-build";
        new Filesystem()->mkdir($empty);

        $port = ($this->server)($this->secret)['port'];
        $process = new Process([PHP_BINARY, 'apps/website/bin/smoke', "http://127.0.0.1:{$port}", $empty, '--panel=/docs-preview/x/settings/served-kernel-test-settings'], $this->repository, ['XDEBUG_MODE' => 'off']);
        $process->run();

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('FAIL  live roots: none found');
    });
});

describe('bin/docs environment', function (): void {
    it('boots the environment the console way', function (?string $appEnv, array $arguments, string $environment, string $debug): void {
        $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'about', ...$arguments], $this->repository, [
            'SYLAMENT_DOCS_SOURCE' => "{$this->root}/source",
            'SYLAMENT_DOCS_VAR' => "{$this->root}/var-env",
            'SYLAMENT_DOCS_CLASS_MAP' => ($this->compiled)() . '/example-classes.php',
            'APP_SECRET' => $this->secret,
            'APP_ENV' => $appEnv ?? false,
            'XDEBUG_MODE' => 'off',
        ]);
        $process->setTimeout(300);
        $process->run();

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput());
        expect(preg_match('/Environment\s+(\S+)/', $process->getOutput(), $foundEnvironment))->toBe(1);
        expect(preg_match('/Debug\s+(\S+)/', $process->getOutput(), $foundDebug))->toBe(1);

        expect([$foundEnvironment[1], $foundDebug[1]])->toBe([$environment, $debug]);
    })->with([
        'default' => [null, [], 'docs', 'true'],
        'APP_ENV' => ['prod', [], 'prod', 'false'],
        '--env wins over APP_ENV' => ['prod', ['--env=docs'], 'docs', 'true'],
        '-e' => [null, ['-e', 'prod'], 'prod', 'false'],
    ]);
});
