<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Panel\HostIdSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Process\Process;
use Symfony\UX\TwigComponent\ComponentFactory;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

beforeEach(function (): void {
    $this->posts = <<<'PHP'
        <?php

        use App\Entity\Post;
        use Sylament\Actions\AttachAction;
        use Sylament\Actions\DetachAction;
        use Sylament\Forms\Components\TextInput;
        use Sylament\Panels\Resources\Pages\EditRecord;
        use Sylament\Panels\Resources\Pages\ListRecords;
        use Sylament\Panels\Resources\RelationManagers\RelationManager;
        use Sylament\Panels\Resources\Resource;
        use Sylament\Schemas\Schema;
        use Sylament\Tables\Columns\TextColumn;
        use Sylament\Tables\Table;
        use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

        final class HostIdSeederTestPostResource extends Resource
        {
            protected static ?string $recordClass = Post::class;

            protected static ?string $slug = 'posts';

            public function form(Schema $schema): Schema
            {
                return $schema->components([TextInput::make('title')]);
            }

            public function table(Table $table): Table
            {
                return $table->columns([TextColumn::make('title')]);
            }

            public function getPages(): array
            {
                return [
                    'index' => HostIdSeederTestListPosts::route('/'),
                    'edit' => HostIdSeederTestEditPost::route('/{record}/edit'),
                ];
            }

            public function getRelations(): array
            {
                return [HostIdSeederTestTagsRelationManager::class];
            }
        }

        #[AsLiveComponent]
        final class HostIdSeederTestListPosts extends ListRecords
        {
            protected static string $resource = HostIdSeederTestPostResource::class;
        }

        #[AsLiveComponent]
        final class HostIdSeederTestEditPost extends EditRecord
        {
            protected static string $resource = HostIdSeederTestPostResource::class;
        }

        #[AsLiveComponent]
        final class HostIdSeederTestTagsRelationManager extends RelationManager
        {
            protected static string $relationship = 'tags';

            public function table(Table $table): Table
            {
                return $table
                    ->columns([TextColumn::make('name')])
                    ->headerActions([AttachAction::make()->recordTitleAttribute('name')])
                    ->recordActions([DetachAction::make()]);
            }
        }

        return HostIdSeederTestPostResource::class;
        PHP;

    DocsKernel::useSource(WorkerDirectory::path() . '/website/host-id-seeder', [
        'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"edit\" />\n",
        'panels/resources/posts.php' => $this->posts,
    ]);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('writes the same frames on every compile, seeding each host of a frame apart', function (): void {
    $root = WorkerDirectory::path() . '/website/host-id-seeder-compile';
    $filesystem = new Filesystem();
    $filesystem->remove($root);

    foreach ([
        ...DocsKernel::fixtures(),
        'navigation.yaml' => "- panels/resources\n",
        'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"index\" />\n\n<Example name=\"panels/resources/posts\" page=\"edit\" />\n",
        'panels/resources/posts.php' => $this->posts,
    ] as $path => $contents) {
        $filesystem->dumpFile("{$root}/source/{$path}", $contents);
    }

    $frames = static function (string $var) use ($root): array {
        $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'docs:compile'], dirname(__DIR__, 3), [
            'SYLAMENT_DOCS_SOURCE' => "{$root}/source",
            'SYLAMENT_DOCS_VAR' => "{$root}/{$var}",
            'APP_ENV' => false,
            'XDEBUG_MODE' => 'off',
        ]);
        $process->setTimeout(300);
        $process->mustRun();

        return [
            (string) file_get_contents("{$root}/{$var}/build/public/docs-frames/panels/resources/1.html"),
            (string) file_get_contents("{$root}/{$var}/build/public/docs-frames/panels/resources/2.html"),
        ];
    };
    $props = static fn(string $html, string $name): array => json_decode(html_entity_decode((string) new Crawler($html)->filter("[data-live-name-value=\"{$name}\"]")->attr('data-live-props-value')), true, flags: JSON_THROW_ON_ERROR);

    [$list, $edit] = $frames('first');

    $listPage = $props($list, 'HostIdSeederTestListPosts');
    $editPage = $props($edit, 'HostIdSeederTestEditPost');
    $manager = $props($edit, 'HostIdSeederTestTagsRelationManager');

    expect($frames('second'))->toBe([$list, $edit])
        ->and($listPage['tableHostId'])->toStartWith('panels_resources_posts_')
        ->and($listPage['actionsHostId'])->toBe($listPage['tableHostId'])
        ->and($editPage['schemasHostId'])->toStartWith('panels_resources_posts_')
        ->and($manager['tableHostId'])->toStartWith('panels_resources_posts_')
        ->not->toBe($editPage['schemasHostId']);
});

it('leaves a host id the mount data gives, and seeds no property the component lacks', function (): void {
    $container = $this::getContainer();
    $requests = $container->get(RequestStack::class);
    $component = new class {
        public ?string $actionsHostId = null;

        public ?string $schemasHostId = null;
    };
    $event = new PreMountEvent($component, ['actionsHostId' => 'given'], $container->get('ux.twig_component.component_factory')->metadataFor('HostIdSeederTestEditPost'));

    $requests->push(new Request(attributes: ['_sylament_panel' => 'panels.resources.posts']));

    try {
        $container->get(HostIdSeeder::class)->onPreMount($event);
    } finally {
        $requests->pop();
    }

    expect($event->getData())->toBe(['actionsHostId' => 'given', 'schemasHostId' => 'panels_resources_posts_' . hash('xxh32', 'HostIdSeederTestEditPost')]);
});

it('seeds nothing outside a panel request, where the compile mounts its inline hosts', function (): void {
    $container = $this::getContainer();
    $component = new class {
        public ?string $actionsHostId = null;
    };
    $event = new PreMountEvent($component, [], $container->get('ux.twig_component.component_factory')->metadataFor('HostIdSeederTestEditPost'));

    $container->get(HostIdSeeder::class)->onPreMount($event);

    expect($event->getData())->toBe([]);
});

it('listens only to the mounts of live components, as UX scopes its own listeners', function (): void {
    $factory = $this::getContainer()->get('ux.twig_component.component_factory');
    assert($factory instanceof ComponentFactory);

    expect($factory->hasListenersFor(PreMountEvent::class, 'SylamentSupport:Badge', []))->toBeFalse()
        ->and($factory->hasListenersFor(PreMountEvent::class, 'HostIdSeederTestEditPost', []))->toBeTrue();
});
