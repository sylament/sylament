<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AccessDecision;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/kernel', []);
});

afterEach(function (): void {
    DocsKernel::restore();
});

describe('without SecurityBundle', function (): void {
    it("refuses currentPassword(), whose validator it never registers", function (): void {
        $this::getContainer();

        expect(fn(): array => TextInput::make('current')->password()->currentPassword()->getValidationConstraints())
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });

    it('authorizes an action by a bool or a closure, and refuses an ability it has no checker to ask', function (): void {
        $this::getContainer();

        expect($this->renderViewComponent(Action::make('publish')->authorize(true)))->toContainElement('button:not([disabled])', 'Publish')
            ->and($this->renderViewComponent(Action::make('archive')->authorize(static fn(): bool => true)))->toContainElement('button:not([disabled])', 'Archive')
            ->and(fn(): bool => Action::make('publish')->authorize('publish')->isAuthorized())
            ->toThrow(LogicException::class, 'symfony/security-bundle')
            ->and(Action::make('archive')->authorizeIndividualRecords(static fn(): bool => true)->getIndividualRecordAuthorizationResponse(new stdClass())->isGranted)->toBeTrue()
            ->and(fn(): AccessDecision => Action::make('delete')->authorizeIndividualRecords('delete')->getIndividualRecordAuthorizationResponse(new stdClass()))
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });

    it('authorizes an editable column by a bool or a closure, and refuses an ability it has no checker to ask', function (): void {
        $this::getContainer();
        $record = new stdClass();

        expect(ToggleColumn::make('featured')->authorize(true)->record($record)->isAuthorized())->toBeTrue()
            ->and(ToggleColumn::make('featured')->authorize(static fn(): bool => false)->record($record)->isAuthorized())->toBeFalse()
            ->and(fn(): bool => ToggleColumn::make('featured')->authorize('update')->record($record)->isDisabled())
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });
});

describe('a resource without SecurityBundle', function (): void {
    beforeEach(function (): void {
        DocsKernel::useSource(WorkerDirectory::path() . '/website/kernel-resource', [
            'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"edit\" />\n\n<Example name=\"panels/resources/answered-posts\" />\n",
            'panels/resources/posts.php' => <<<'PHP'
                <?php

                use App\Entity\Post;
                use Sylament\Forms\Components\TextInput;
                use Sylament\Panels\Resources\Pages\EditRecord;
                use Sylament\Panels\Resources\Pages\ListRecords;
                use Sylament\Panels\Resources\RelationManagers\RelationManager;
                use Sylament\Panels\Resources\Resource;
                use Sylament\Schemas\Schema;
                use Sylament\Tables\Columns\TextColumn;
                use Sylament\Tables\Table;
                use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

                final class KernelTestPostResource extends Resource
                {
                    protected static ?string $recordClass = Post::class;

                    protected static ?string $slug = 'posts';

                    protected static ?string $recordTitleAttribute = 'title';

                    public function form(Schema $schema): Schema
                    {
                        return $schema->components([TextInput::make('title')]);
                    }

                    public function getPages(): array
                    {
                        return [
                            'index' => KernelTestListPosts::route('/'),
                            'edit' => KernelTestEditPost::route('/{record}/edit'),
                        ];
                    }

                    public function getRelations(): array
                    {
                        return [KernelTestTagsRelationManager::class];
                    }
                }

                #[AsLiveComponent]
                final class KernelTestListPosts extends ListRecords
                {
                    protected static string $resource = KernelTestPostResource::class;
                }

                #[AsLiveComponent]
                final class KernelTestEditPost extends EditRecord
                {
                    protected static string $resource = KernelTestPostResource::class;
                }

                #[AsLiveComponent]
                final class KernelTestTagsRelationManager extends RelationManager
                {
                    protected static string $relationship = 'tags';

                    public function table(Table $table): Table
                    {
                        return $table->columns([TextColumn::make('name')]);
                    }
                }

                return KernelTestPostResource::class;
                PHP,
            // A panel of its own: its explicit opt-in throws without SecurityBundle, so the sidebar of any panel listing it would.
            'panels/resources/answered-posts.php' => <<<'PHP'
                <?php

                use App\Entity\Post;
                use Sylament\Panels\Resources\Resource;

                final class KernelTestAnsweredPostResource extends Resource
                {
                    protected static ?string $recordClass = Post::class;

                    protected static bool $shouldCheckPolicyExistence = false;
                }

                return KernelTestAnsweredPostResource::class;
                PHP,
        ]);
    });

    it('renders a framed resource page, its crumbs and a manager, and allows every ability', function (): void {
        $page = $this->visit('/docs-preview/panels/resources/posts/posts/1/edit');
        $container = $this::getContainer();
        $container->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'panels.resources.posts']));
        $posts = $container->get(ResourceRegistry::class)->get('KernelTestPostResource');
        $post = $posts->getEntityManager()->find(Post::class, 1);
        assert($post instanceof Post);

        expect($page)->toContainElement(SupportSelectors::LINKED_BREADCRUMB, 'Posts')
            ->and($page)->toContainElement(Selectors::RELATION_MANAGER)
            ->and($posts->canViewAny())->toBeTrue()
            ->and($posts->canEdit($post))->toBeTrue()
            ->and($posts->getRecordAccessResponse($post)->isGranted)->toBeTrue();
    });

    it('throws naming symfony/security-bundle under strictAuthorization() and checkPolicyExistence(false)', function (): void {
        $container = $this::getContainer();
        $container->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'panels.resources.posts']));
        $resources = $container->get(ResourceRegistry::class);

        expect(fn(): bool => $resources->get('KernelTestAnsweredPostResource')->canViewAny())
            ->toThrow(LogicException::class, 'calls checkPolicyExistence(false), which needs a voter to answer the ability [viewAny] on [' . Post::class . ']: install symfony/security-bundle');

        $container->get(PanelRegistry::class)->get('panels.resources.posts')?->strictAuthorization();

        expect(fn(): bool => $resources->get('KernelTestPostResource')->canViewAny())
            ->toThrow(LogicException::class, 'Panel "panels.resources.posts" calls strictAuthorization(), which needs a voter to answer the ability [viewAny] on [' . Post::class . ']: install symfony/security-bundle')
            ->and(fn(): bool => $resources->get('KernelTestAnsweredPostResource')->canViewAny())
            ->toThrow(LogicException::class, 'Panel "panels.resources.posts" calls strictAuthorization(), which needs a voter to answer the ability [viewAny] on [' . Post::class . ']: install symfony/security-bundle');
    });
});
