<?php

declare(strict_types=1);

namespace Sylament\Panels\Testing;

use LogicException;
use Sylament\Actions\Testing\Contracts\PreparesLiveComponentMount;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\EventListener\RestoreLiveComponentPanelListener;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
use Sylament\Panels\Resources\Pages\PageRegistration;
use Sylament\Panels\Resources\ParentResourceRegistration;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Sylament\Panels\Twig\Components\SimpleUserMenu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\UX\TwigComponent\ComponentFactory;

/**
 * Stamps a component on the live route with the path of the page it belongs to, and puts that page's live prefix on
 * the router context, as a request for the page would, since UX's tester mounts it in the test process, outside any
 * request: a page's own route in its panel, else in the one panel that routes it, a relation manager's owner page
 * alike, a nested one's parent keys read off the owner record unless the mount data names them, the home of its panel
 * for the global search and the user menu, the page request on the stack for any other component, else the home of the
 * component's panel. A component it places in a panel other than the one its mount data resolves is mounted with that
 * panel's `panelId`, and a manager whose parent keys it read off its owner record with those keys as its
 * `parentRecords`, as a browser's would be. It refuses to guess between several panels that route a page, or a nested
 * owner page's parent keys its owner record does not lead to, and leaves a mount whose data cannot fill its page's route
 * to the component's own checks.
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
        $ownerPageClass = is_subclass_of($class, RelationManager::class) && is_string($pageClass) && is_subclass_of($pageClass, ResourcePage::class) ? $pageClass : null;
        $readParentRecords = $ownerPageClass !== null && ! array_key_exists('parentRecords', $data) ? $this->readOwnerParentRecords($ownerPageClass, $data['ownerRecord'] ?? null) : null;

        if ($readParentRecords !== null) {
            $data['parentRecords'] = $readParentRecords;
        }

        try {
            [$path, $pagePanel] = match (true) {
                is_subclass_of($class, Page::class) => $this->generatePagePath($class, $class, $panel, $this->readRouteParameters($data)),
                $ownerPageClass !== null => $this->generateOwnerPagePath($class, $ownerPageClass, $panel, $data['ownerRecord'] ?? null, $data['parentRecords'] ?? [], isReadOff: $readParentRecords !== null),
                is_subclass_of($class, RelationManager::class) => null,
                is_a($class, GlobalSearch::class, true), is_a($class, SimpleUserMenu::class, true) => null,
                default => [$this->readServedPath(), $panel],
            } ?? [null, $panel];
        } catch (MissingMandatoryParametersException|InvalidParameterException) {
            // The component's own mount refuses the data it lacks; one that mounts anyway fails to generate its live URL.
            return $data;
        }

        $page = ($path === null ? null : $this->pagePaths->readPagePath($path)) ?? ($panel instanceof Panel ? $this->pagePaths->readHomePagePath($panel) : null);

        if ($page === null) {
            return $data;
        }

        [$pagePath, $prefix] = $page;

        $this->router->getContext()->setParameter(PanelRouteLoader::LIVE_PREFIX, $prefix);

        return [
            ...$data,
            ...($pagePanel instanceof Panel && $pagePanel->getId() !== $panel?->getId() ? ['panelId' => $pagePanel->getId()] : []),
            RestoreLiveComponentPanelListener::PAGE_ATTRIBUTE => $pagePath,
        ];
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
     * The parent keys of the manager's nested owner page, read off the owner record its key names through the page's
     * resource, as the page's own URL fills them; null where the page nests under nothing or the key names no record,
     * which the manager's mount refuses.
     *
     * @param class-string<ResourcePage> $pageClass
     *
     * @return array<string, string>|null
     */
    private function readOwnerParentRecords(string $pageClass, mixed $ownerRecord): ?array
    {
        $key = is_string($ownerRecord) || is_int($ownerRecord) ? $ownerRecord : null;
        $resource = $this->findResource($pageClass);

        if ($key === null || ! $resource instanceof Resource || ! $resource->getParentResourceRegistration() instanceof ParentResourceRegistration) {
            return null;
        }

        $record = $resource->resolveRecordRouteBinding($key);

        return $record === null ? null : $resource->guessParentRecords($record);
    }

    /**
     * The path of the manager's owner page for its owner record and the parent keys a nested page's path needs; a key
     * naming no record, or parent keys the mount data names that cannot fill the path, are left to the manager's mount,
     * which refuses them.
     *
     * @param class-string               $manager
     * @param class-string<ResourcePage> $pageClass
     * @param bool                       $isReadOff whether the parent keys were read off the owner record rather than named by the mount data
     *
     * @return array{string, Panel}|null the page's path and the panel that routes it
     *
     * @throws LogicException when the keys read off the owner record leave out one the nested page's path needs
     */
    private function generateOwnerPagePath(string $manager, string $pageClass, ?Panel $panel, mixed $ownerRecord, mixed $parentRecords, bool $isReadOff): ?array
    {
        $key = is_string($ownerRecord) || is_int($ownerRecord) ? $ownerRecord : null;
        $parameters = [...$this->readRouteParameters(['parentRecords' => $parentRecords]), ...($key === null ? [] : ['record' => $key])];

        try {
            return $this->generatePagePath($manager, $pageClass, $panel, $parameters);
        } catch (MissingMandatoryParametersException $exception) {
            if (! $isReadOff) {
                throw $exception;
            }

            throw new LogicException(sprintf(
                'The tester cannot place the component [%s] on its owner page: the path of the nested page [%s] needs parent keys ("%s") that cannot be read off its owner record [%s], whose parent is unset or reached through a many-to-many association.',
                $manager,
                $pageClass,
                implode('", "', $exception->getMissingParameters()),
                $key,
            ), previous: $exception);
        }
    }

    /**
     * The path of the page's route in the panel, else in the one panel that routes the page, as a browser reaches the
     * page only there; a page several other panels route is the test's to place by its `panelId`, and one no panel
     * routes has no path of its own.
     *
     * @param class-string                 $component the component the test mounts: the page, or a relation manager it embeds
     * @param class-string<Page>           $class
     * @param array<string, object|scalar> $parameters
     *
     * @return array{string, Panel}|null the page's path and the panel that routes it
     */
    private function generatePagePath(string $component, string $class, ?Panel $panel, array $parameters): ?array
    {
        $path = $panel instanceof Panel ? $this->generatePagePathIn($class, $panel, $parameters) : null;

        if ($panel instanceof Panel && $path !== null) {
            return [$path, $panel];
        }

        $routing = [];

        foreach ($this->panels->all() as $candidate) {
            $candidatePath = $this->generatePagePathIn($class, $candidate, $parameters);

            if ($candidatePath !== null) {
                $routing[$candidate->getId()] = [$candidatePath, $candidate];
            }
        }

        if (count($routing) <= 1) {
            return array_first($routing);
        }

        throw new LogicException(sprintf(
            'The tester cannot tell which page the component [%s] posts its live requests under: %s ("%s"). Mount it with the "panelId" of the panel whose page the test drives.',
            $component,
            $panel instanceof Panel
                ? sprintf('panel "%s" does not route [%s], and several panels do', $panel->getId(), $class)
                : sprintf('its mount data names no registered panel, none is current or default, and several panels route [%s]', $class),
            implode('", "', array_keys($routing)),
        ));
    }

    /**
     * The path of the page's route in the panel, or null when the panel does not route the page: a resource page's
     * through its resource's URL builder, which reads a nested page's parent keys off a record it is given, as the
     * page's own URL does; a route the parameters cannot fill throws, naming the parameter it lacks.
     *
     * @param class-string<Page>           $class
     * @param array<string, object|scalar> $parameters
     */
    private function generatePagePathIn(string $class, Panel $panel, array $parameters): ?string
    {
        try {
            if (! is_subclass_of($class, ResourcePage::class)) {
                return $this->readPath($this->router->generate($class::getRouteName($panel), $parameters));
            }

            $resource = $this->findResource($class);

            if (! $resource instanceof Resource) {
                return null;
            }

            $key = array_find_key($resource->getPages(), static fn(PageRegistration $registration): bool => $registration->page === $class);

            return $key === null ? null : $this->readPath($resource->getUrl($key, $parameters, isAbsolute: false, panel: $panel, shouldGuessMissingParameters: true));
        } catch (RouteNotFoundException) {
            return null;
        }
    }

    /**
     * The resource the page belongs to, or null when it is not a registered one.
     *
     * @param class-string<ResourcePage> $class
     */
    private function findResource(string $class): ?Resource
    {
        $resourceClass = $class::getResource();

        return $this->resources->has($resourceClass) ? $this->resources->get($resourceClass) : null;
    }

    /**
     * The path info a request for the URL arrives with: below the base URL, on whatever host the route names.
     */
    private function readPath(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $baseUrl = $this->router->getContext()->getBaseUrl();

        return str_starts_with($path, $baseUrl) ? mb_substr($path, mb_strlen($baseUrl)) : $path;
    }
}
