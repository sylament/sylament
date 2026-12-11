<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleLoader;
use Sylament\Website\Example\ExampleRenderer;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/origin-relative-router', [
        'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"edit\" />\n",
        'panels/resources/posts.php' => <<<'PHP'
            <?php

            use App\Entity\Post;
            use Sylament\Forms\Components\TextInput;
            use Sylament\Panels\Resources\Pages\EditRecord;
            use Sylament\Panels\Resources\Pages\ListRecords;
            use Sylament\Panels\Resources\Resource;
            use Sylament\Schemas\Schema;
            use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

            final class OriginRelativeRouterTestPostResource extends Resource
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
                        'index' => OriginRelativeRouterTestListPosts::route('/'),
                        'edit' => OriginRelativeRouterTestEditPost::route('/{record}/edit'),
                    ];
                }
            }

            #[AsLiveComponent]
            final class OriginRelativeRouterTestListPosts extends ListRecords
            {
                protected static string $resource = OriginRelativeRouterTestPostResource::class;
            }

            #[AsLiveComponent]
            final class OriginRelativeRouterTestEditPost extends EditRecord
            {
                protected static string $resource = OriginRelativeRouterTestPostResource::class;
            }

            return OriginRelativeRouterTestPostResource::class;
            PHP,
    ]);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it("writes a framed page's links as paths on the origin that serves the frame", function (): void {
    $root = $this::getContainer()->getParameter('sylament_docs.source_root');
    $example = $this::getContainer()->get(ExampleLoader::class)->load($root, 'panels/resources/posts', 'panels/resources.md', 6);
    $frame = new Crawler((string) $this::getContainer()->get(ExampleRenderer::class)->render($example, 'docs_panels_resources_1', page: 'edit')->html);
    $links = $frame->filter('[href]')->each(static fn(Crawler $element): string => (string) $element->attr('href'));

    expect($links)->toContain('/docs-preview/panels/resources/posts/posts')
        ->and(array_values(array_filter($links, static fn(string $link): bool => preg_match('#^(https?:)?//#', $link) === 1)))->toBe([]);
});

it('generates a path for a URL asked for with a host, and leaves every other kind as asked', function (): void {
    $generator = $this::getContainer()->get(UrlGeneratorInterface::class);
    $name = 'sylament.panels.resources.posts.resources.posts.index';

    expect($generator->generate($name, referenceType: UrlGeneratorInterface::ABSOLUTE_URL))->toBe('/docs-preview/panels/resources/posts/posts')
        ->and($generator->generate($name, referenceType: UrlGeneratorInterface::NETWORK_PATH))->toBe('/docs-preview/panels/resources/posts/posts')
        ->and($generator->generate($name, referenceType: UrlGeneratorInterface::RELATIVE_PATH))->toBe('docs-preview/panels/resources/posts/posts');
});
