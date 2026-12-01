<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\Testable;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Website\CompileError;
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
    ) {
    }

    /**
     * @param string $key unique on the page: the schema's key, or the live root's id
     */
    public function render(Example $example, string $key): RenderedExample
    {
        try {
            $html = match ($example->kind) {
                ExampleKind::Schema => $this->renderSchema($example, $key),
                ExampleKind::Table => $this->createLiveComponent('Docs:TableExample', $example, $key)->render()->toString(),
                ExampleKind::Action => $this->renderAction($example, $key),
                ExampleKind::Page => $this->renderPage($example),
                ExampleKind::Twig => $this->twig->createTemplate($this->stringValue($example), $example->name)->render(),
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
            framed: $example->kind === ExampleKind::Page,
            code: $this->shownCode->of($example),
            language: $example->kind === ExampleKind::Twig ? 'twig' : 'php',
        );
    }

    /**
     * Renders the components as a page renders a schema: in a schema keyed `$key`, so the
     * fields' ids are unique on the page, registered on a host with no live root.
     */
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

    private function renderSchema(Example $example, string $key): string
    {
        // The file's components are memoised for the whole compile, so each render binds clones:
        // a component caches the key of the first schema it renders in.
        $components = [];

        foreach (is_array($example->value) ? $example->value : [$example->value] as $component) {
            if (! $component instanceof Component) {
                throw new LogicException(sprintf('The schema example %s returns no schema components.', $example->name));
            }

            $components[] = $component->getClone();
        }

        $host = new class implements InteractsWithSchemas {
            use HasSchemas;

            /**
             * @var array<string, mixed>
             */
            public array $data = [];
        };

        $schema = $host->makeSchema()->statePath('data')->components($components);
        $host->cacheSchema($key, $schema);

        return (string) $schema->render($this->twig);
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

        $uri = '/' . DocsPanelProvider::PATH . $page::getRoutePath();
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
     * tester's placeholder id is the same for every root.
     */
    private function createLiveComponent(string $name, Example $example, string $key): Testable
    {
        $client = $this->newClient();

        return new Testable(new TestLiveComponent(
            $this->componentFactory->metadataFor($name),
            ['example' => $example->name, 'attributes' => ['id' => $key]],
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
