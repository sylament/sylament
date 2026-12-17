<?php

declare(strict_types=1);

namespace Sylament\Panels\Testing;

use Sylament\Actions\Testing\Contracts\PreparesLiveComponentMount;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\EventListener\RestoreLiveComponentPanelListener;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
use Sylament\Panels\Resources\Pages\PageRegistration;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\UX\TwigComponent\ComponentFactory;

/**
 * Stamps a component on the live route with the path of the page it belongs to, and puts that page's live prefix on
 * the router context, as a request for the page would, since UX's tester mounts it in the test process, outside any
 * request: a page's own route in its panel, a relation manager's owner page, the page request on the stack for any
 * other component, else the home of the component's panel.
 *
 * @internal a test-only service, removed from every container that is not a test container
 */
class LivePagePathPreparer implements PreparesLiveComponentMount
{
    public function __construct(
        private readonly ComponentFactory $components,
        private readonly RouterInterface $router,
        private readonly RequestStack $requests,
        private readonly PanelRegistry $panels,
        private readonly CurrentPanel $currentPanel,
        private readonly ResourceRegistry $resources,
        private readonly LivePagePathListener $pagePaths,
    ) {}

    public function prepare(string $name, array $data): array
    {
        $metadata = $this->components->metadataFor($name);

        if ($metadata->get('route') !== SylamentPanelsBundle::LIVE_ROUTE) {
            return $data;
        }

        $panel = $this->resolvePanel($data['panelId'] ?? null);
        $class = $metadata->getClass();
        $pageClass = $data['pageClass'] ?? null;
        $ownerRecord = $data['ownerRecord'] ?? null;
        $path = match (true) {
            is_subclass_of($class, Page::class) => $this->generatePagePath($class, $panel, $this->readRouteParameters($data)),
            is_subclass_of($class, RelationManager::class) => is_string($pageClass) && is_subclass_of($pageClass, Page::class)
                ? $this->generatePagePath($pageClass, $panel, is_scalar($ownerRecord) ? ['record' => $ownerRecord] : [])
                : null,
            default => $this->readServedPath(),
        };
        $page = ($path === null ? null : $this->pagePaths->readPagePath($path)) ?? $this->readHomePagePath($panel);

        if ($page === null) {
            return $data;
        }

        [$pagePath, $prefix] = $page;

        $this->router->getContext()->setParameter(PanelRouteLoader::LIVE_PREFIX, $prefix);

        return [...$data, RestoreLiveComponentPanelListener::PAGE_ATTRIBUTE => $pagePath];
    }

    /**
     * The path of the request on the stack when a panel's route serves it, as `LivePagePathListener` reads a page
     * request: one a test pushes with `_sylament_panel` alone makes a panel current and names no page.
     */
    private function readServedPath(): ?string
    {
        $request = $this->requests->getCurrentRequest();

        if (! $request instanceof Request || ($request->attributes->get('_canonical_route') ?? $request->attributes->get('_route')) === null || ! $request->attributes->has('_sylament_panel')) {
            return null;
        }

        return $request->getPathInfo();
    }

    /**
     * Where a component no page of its panel holds posts: the panel's home, under the panel-wide rule and no page's.
     *
     * @return array{string, string}|null the home's path and its live prefix
     */
    private function readHomePagePath(?Panel $panel): ?array
    {
        $path = $panel instanceof Panel ? $this->generatePath($panel->generateRouteName('home'), []) : null;

        return $path === null ? null : $this->pagePaths->readPagePath($path);
    }

    /**
     * The panel the component answers for, as it resolves it: the `panelId` its mount data names, else the current
     * panel, else the default one.
     */
    private function resolvePanel(mixed $panelId): ?Panel
    {
        return (is_string($panelId) ? $this->panels->get($panelId) : null)
            ?? $this->currentPanel->get()
            ?? array_find($this->panels->all(), static fn(Panel $panel): bool => $panel->isDefault());
    }

    /**
     * The mount data a page's route placeholders read, a nested page's parent keys among them; the generator puts any
     * the route does not declare in the query string, which the path leaves out.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, scalar>
     */
    private function readRouteParameters(array $data): array
    {
        $parentRecords = $data['parentRecords'] ?? null;
        $parameters = [];

        foreach ([...$data, ...(is_array($parentRecords) ? $parentRecords : [])] as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $parameters[$key] = $value;
            }
        }

        return $parameters;
    }

    /**
     * @param class-string<Page>    $class
     * @param array<string, scalar> $parameters
     */
    private function generatePagePath(string $class, ?Panel $panel, array $parameters): ?string
    {
        if (! $panel instanceof Panel) {
            return null;
        }

        $routeName = is_subclass_of($class, ResourcePage::class)
            ? $this->findResourcePageRouteName($class, $panel)
            : $class::getRouteName($panel);

        return $routeName === null ? null : $this->generatePath($routeName, $parameters);
    }

    /**
     * The route of the resource page the class registers as, else the one it stands in for as a subclass.
     *
     * @param class-string<ResourcePage> $class
     */
    private function findResourcePageRouteName(string $class, Panel $panel): ?string
    {
        $resourceClass = $class::getResource();

        if (! $this->resources->has($resourceClass)) {
            return null;
        }

        $resource = $this->resources->get($resourceClass);
        $pages = $resource->getPages();
        $key = array_find_key($pages, static fn(PageRegistration $registration): bool => $registration->page === $class)
            ?? array_find_key($pages, static fn(PageRegistration $registration): bool => is_subclass_of($class, $registration->page));

        return $key === null ? null : $resource->getRouteBaseName($panel) . '.' . $key;
    }

    /**
     * The path info a request for the route's URL arrives with: below the base URL, on whatever host the route names.
     *
     * @param array<string, scalar> $parameters
     */
    private function generatePath(string $routeName, array $parameters): ?string
    {
        try {
            $url = $this->router->generate($routeName, $parameters);
        } catch (RoutingException) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $baseUrl = $this->router->getContext()->getBaseUrl();

        return str_starts_with($path, $baseUrl) ? mb_substr($path, mb_strlen($baseUrl)) : $path;
    }
}
