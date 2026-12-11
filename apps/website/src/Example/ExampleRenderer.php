<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\Testable;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Website\CompileError;
use Sylament\Website\Database\FixtureDatabase;
use Sylament\Website\Panel\DocsPanelProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\Icons\Exception\IconNotFoundException;
use Symfony\UX\LiveComponent\LiveComponentHydrator;
use Symfony\UX\LiveComponent\Metadata\LiveComponentMetadataFactory;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;
use Symfony\UX\TwigComponent\ComponentFactory;
use Throwable;
use Twig\Environment;

/**
 * Renders an example's preview through Sylament itself, in the docs kernel.
 */
final readonly class ExampleRenderer
{
    /**
     * @param Closure(): KernelBrowser $client a new client, with its own cookies, for every render
     */
    public function __construct(
        private Environment $twig,
        #[Autowire(service: 'ux.twig_component.component_factory')]
        private ComponentFactory $componentFactory,
        #[Autowire(service: 'ux.live_component.component_hydrator')]
        private LiveComponentHydrator $hydrator,
        #[Autowire(service: 'ux.live_component.metadata_factory')]
        private LiveComponentMetadataFactory $metadataFactory,
        private UrlGeneratorInterface $router,
        #[AutowireServiceClosure('test.client')]
        private Closure $client,
        private ShownCode $shownCode,
        private RequestStack $requestStack,
        private FixtureDatabase $fixtureDatabase,
        private PanelRegistry $panels,
        private ResourceRegistry $resources,
    ) {}

    /**
     * Every host takes the key as each of its host ids, which prefix its component keys, its modals' ids and a
     * table's filters form, so a compile of unchanged sources writes the same pages; a host id is random per mount
     * otherwise.
     *
     * @param string      $key          unique on the page: the schema's key, or the live root's id
     * @param string|null $record       the fixture entity a schema or table example binds, by its short name
     * @param string|null $relationship the fixture entity's association a table example lists (`Post.tags`)
     * @param string|null $page         the page a resource example frames, by its key in `getPages()`, or none to render its form inline
     */
    public function render(Example $example, string $key, bool $submit = false, ?string $record = null, ?string $relationship = null, ?string $page = null): RenderedExample
    {
        // A mount signs the database's log into the host's props, so each example starts from the seed.
        $this->fixtureDatabase->reset();

        try {
            $html = match ($example->kind) {
                ExampleKind::Schema => $this->createLiveComponent('Docs:SchemaExample', $example, $key, ['key' => $key, 'submit' => $submit, 'record' => $record ?? ''])->render()->toString(),
                ExampleKind::Resource => $page === null
                    ? $this->createLiveComponent('Docs:SchemaExample', $example, $key, ['key' => $key])->render()->toString()
                    : $this->renderResourcePage($example, $page),
                ExampleKind::Table => $this->createLiveComponent('Docs:TableExample', $example, $key, ['record' => $record ?? '', 'relationship' => $relationship ?? '', 'tableHostId' => $key])->render()->toString(),
                ExampleKind::Action => $this->renderAction($example, $key),
                ExampleKind::Page => $this->renderPage($example),
                ExampleKind::Twig => '<div class="sy-docs-row">' . $this->twig->createTemplate($this->stringValue($example), $example->name)->render() . '</div>',
            };
        } catch (Throwable $throwable) {
            $icon = $this->missingIcon($throwable);

            if ($icon === null) {
                throw $throwable;
            }

            throw new CompileError($this->relativeFile($example), 1, sprintf('the icon "%1$s" is not imported: run php apps/website/bin/docs ux:icons:import %1$s', $icon), $throwable);
        }

        return new RenderedExample(
            html: $html,
            framed: $example->kind === ExampleKind::Page || ($example->kind === ExampleKind::Resource && $page !== null),
            code: $this->shownCode->of($example->name, $example->file),
            language: $example->kind === ExampleKind::Twig ? 'twig' : 'php',
        );
    }

    /**
     * The example's code alone, for a tag marked `no-preview`: the file is sliced, never run.
     *
     * @param string $file the file `ExampleLoader::locate()` found
     */
    public function renderCode(string $name, string $file): RenderedExample
    {
        return new RenderedExample(
            html: null,
            framed: false,
            code: $this->shownCode->of($name, $file),
            language: str_ends_with($file, '.html.twig') ? 'twig' : 'php',
        );
    }

    /**
     * The host a page's notifications appear in, rendered once as an application's layout renders it: it
     * pulls the flash bag, so it renders inside a request that holds a session.
     */
    public function renderNotificationsHost(): string
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $this->requestStack->push($request);

        try {
            return $this->twig->createTemplate('<twig:SylamentNotifications:Notifications />', 'notifications-host')->render();
        } finally {
            $this->requestStack->pop();
        }
    }

    private function renderAction(Example $example, string $key): string
    {
        if (! $example->value instanceof Action) {
            throw new LogicException(sprintf('The action example %s returns no action.', $example->name));
        }

        return $this->createLiveComponent('Docs:ActionExample', $example, $key)->render()->toString();
    }

    private function renderPage(Example $example): string
    {
        $page = $example->value;

        if (! is_string($page) || ! is_subclass_of($page, Page::class)) {
            throw new LogicException(sprintf('The page example %s returns no page class.', $example->name));
        }

        return $this->frame($this->router->generate($page::getRouteName($this->panelOf($example))));
    }

    /**
     * A page whose route takes a record shows the first record, by key, that the resource's query lists,
     * as a `relationship` example lists its entity's first record's association; its URL is built for the
     * example's own panel, since the compile runs in no panel's request.
     */
    private function renderResourcePage(Example $example, string $page): string
    {
        $resourceClass = $example->value;

        if (! is_string($resourceClass) || ! is_subclass_of($resourceClass, Resource::class)) {
            throw new LogicException(sprintf('The resource example %s returns no resource class.', $example->name));
        }

        $resource = $this->resources->get($resourceClass);
        $registration = $resource->getPages()[$page] ?? throw new LogicException(sprintf('The resource %s has no page "%s".', $resourceClass, $page));
        $uri = $resource->getUrl(
            $page,
            str_contains($registration->path, '{record}') ? ['record' => $this->firstRecord($resource)] : [],
            isAbsolute: false,
            panel: $this->panelOf($example),
            shouldGuessMissingParameters: true,
        );

        // Finding the record opened the database, and the frame's request starts from the seed.
        $this->fixtureDatabase->reset();

        return $this->frame($uri);
    }

    private function firstRecord(Resource $resource): object
    {
        $query = $resource->getRecordQuery()->setMaxResults(1);
        $alias = $query->getRootAliases()[0] ?? throw new LogicException(sprintf('The record query of %s names no root alias.', $resource::class));

        IdentifierConstraint::orderBy($query, $alias, $resource->getRecordClass(), 'asc');

        $record = $query->getQuery()->getOneOrNullResult();

        return is_object($record) ? $record : throw new LogicException(sprintf('The resource %s lists no record for its page to show.', $resource::class));
    }

    private function panelOf(Example $example): Panel
    {
        return $this->panels->get(DocsPanelProvider::panelId($example->name))
            ?? throw new LogicException(sprintf('No docs panel serves the example %s.', $example->name));
    }

    private function frame(string $uri): string
    {
        $client = $this->newClient();
        $client->catchExceptions(false);
        $client->request('GET', $uri);

        $response = $client->getResponse();

        if (! $response->isSuccessful()) {
            throw new LogicException(sprintf('[GET %s] answered [%d].', $uri, $response->getStatusCode()));
        }

        return (string) $response->getContent();
    }

    /**
     * Mounts the host on the example by its name, with the live root's id set, since the
     * tester's placeholder id is the same for every root, and the actions and schemas host ids
     * every docs host has.
     *
     * @param array<string, mixed> $props further live props of the host
     */
    private function createLiveComponent(string $name, Example $example, string $key, array $props = []): Testable
    {
        $client = $this->newClient();

        return new Testable(new TestLiveComponent(
            $this->componentFactory->metadataFor($name),
            ['example' => $example->name, 'attributes' => ['id' => $key], 'actionsHostId' => $key, 'schemasHostId' => $key, ...$props],
            $this->componentFactory,
            $client,
            $this->hydrator,
            $this->metadataFactory,
            $this->router,
        ), $client);
    }

    /**
     * The client serves every request on the kernel the compile runs in: a reboot would
     * replace the container under the compile's own services.
     */
    private function newClient(): KernelBrowser
    {
        $client = ($this->client)();
        $client->disableReboot();

        return $client;
    }

    private function stringValue(Example $example): string
    {
        if (! is_string($example->value)) {
            throw new LogicException(sprintf('The twig example %s holds no template source.', $example->name));
        }

        return $example->value;
    }

    private function missingIcon(Throwable $throwable): ?string
    {
        for ($cause = $throwable; $cause instanceof Throwable; $cause = $cause->getPrevious()) {
            if ($cause instanceof IconNotFoundException && preg_match('/^The icon "([^"]+)"/', $cause->getMessage(), $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }

    private function relativeFile(Example $example): string
    {
        return $example->name . ($example->kind === ExampleKind::Twig ? '.html.twig' : '.php');
    }
}
