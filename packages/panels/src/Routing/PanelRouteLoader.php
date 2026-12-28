<?php

declare(strict_types=1);

namespace Sylament\Panels\Routing;

use Closure;
use LogicException;
use ReflectionClass;
use ReflectionFunction;
use ReflectionParameter;
use Sylament\Panels\Auth\GuestPageController;
use Sylament\Panels\Auth\Http\Controllers\BlockEmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailVerificationController;
use Sylament\Panels\Auth\LoginController;
use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\Controllers\RedirectToHomeController;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ParentResourceRegistration;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouteCompiler;

/**
 * @internal
 */
readonly class PanelRouteLoader
{
    /**
     * The live route's leading variable, which the router context fills: the page's path below any import prefix,
     * without its leading slash, then the segment.
     */
    public const string LIVE_PREFIX = '_sylament_live_prefix';

    /**
     * The path segment between a page's path and the component a live request names.
     */
    public const string LIVE_SEGMENT = '_live';

    /**
     * @param ?Closure $rateLimiterBuilder the service's closure, null on a kernel without it, and never called, as `$mailer`: building either would read its environment variables while the routes load
     */
    public function __construct(
        private PanelRegistry $registry,
        private ResourceRegistry $resources,
        private PhpFileLoader $routeFileLoader,
        private string $environment,
        private bool $hasSecurityBundle = true,
        private ?Closure $rateLimiterBuilder = null,
        private ?Closure $mailer = null,
    ) {}

    public function __invoke(): RouteCollection
    {
        $hosted = [];
        $hostless = [];
        $owners = [];
        $paths = [];
        $mounts = [];
        $livePaths = [];
        $routes = new RouteCollection();

        foreach ($this->registry->all() as $panel) {
            $domains = $panel->getDomains();
            $panelPath = '/' . mb_trim($panel->getPath(), '/');
            $livePaths[mb_ltrim($panelPath, '/')] = true;

            foreach ($domains === [] ? [null] : $domains as $domain) {
                $mount = sprintf('"%s" on %s', $panelPath, $domain === null ? 'every host' : sprintf('host "%s"', mb_strtolower($domain)));

                if (isset($mounts[$mount])) {
                    throw new LogicException(sprintf('Panels "%s" and "%s" both mount at %s: give one of them another path() or domain().', $mounts[$mount], $panel->getId(), $mount));
                }

                $mounts[$mount] = $panel->getId();
                $collection = new RouteCollection();

                $panel->registerRoutesForDomain($domain, function () use ($panel, $panelPath, $domain, $collection, &$owners, &$paths): void {
                    $this->loadPanel($panel, $panelPath, $domain, $collection, $owners, $paths);
                });

                if ($domain === null) {
                    $hostless[] = $collection;

                    continue;
                }

                $collection->setHost($domain);
                $hosted[] = $collection;
            }

            $this->trackClassFile($routes, $this->registry->getProviderClass($panel->getId()));
        }

        foreach ([...$hosted, ...$hostless] as $collection) {
            $routes->addCollection($collection);
        }

        if ($livePaths !== []) {
            $routes->add(SylamentPanelsBundle::LIVE_ROUTE, $this->createLiveRoute(array_map(strval(...), array_keys($livePaths))));
        }

        return $routes;
    }

    /**
     * Mounts one panel for the domain it registers routes for: its own routes first, so a static
     * path of theirs wins over a page's placeholder, then its pages and resources, then the home
     * route when nothing answers `GET` at its root; a page or a route of its own there takes the
     * home route's name as an alias, so `route('home')` and `getUrl()` still generate the root's URL.
     *
     * @param array<string, string> $owners route name => the mount that claimed it, accumulated across panels
     * @param array<string, string> $paths  method, host and path => the mount that holds it, accumulated across panels
     */
    private function loadPanel(Panel $panel, string $panelPath, ?string $domain, RouteCollection $routes, array &$owners, array &$paths): void
    {
        if ($panel->hasLogin() && ! $this->hasSecurityBundle) {
            throw new LogicException(sprintf('Panel "%s" calls login(), which signs in through SecurityBundle: install symfony/security-bundle and register it, or remove the call.', $panel->getId()));
        }

        $this->assertAccountPagesHavePackages($panel);

        $own = $this->loadOwnRoutes($panel, $panelPath, $owners);
        $routes->addCollection($own);

        if ($panel->hasLogin()) {
            $this->addAuthRoutes($routes, $own, $owners, $paths, $domain, $panel, $panelPath);
        }

        $this->addAccountRoutes($routes, $own, $owners, $paths, $domain, $panel, $panelPath);

        foreach ($panel->getPages() as $pageClass) {
            if (! is_subclass_of($pageClass, Page::class)) {
                throw new LogicException(sprintf('The pages() entry "%s" on panel "%s" is not a %s subclass.', $pageClass, $panel->getId(), Page::class));
            }

            $path = '/' . mb_trim($panelPath . $pageClass::getRoutePath(), '/');

            $this->assertOwnRoutesLeavePathFree($own, $panel, $path, sprintf('page %s', $pageClass));
            $this->addRoute($routes, $owners, $paths, $domain, $pageClass::getRouteName($panel), $path, $panel, $pageClass, sprintf('page %s', $pageClass));
            $this->trackClassFile($routes, $pageClass);
        }

        foreach ($panel->getResources() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class)) {
                throw new LogicException(sprintf('The resources() entry "%s" on panel "%s" is not a %s subclass.', $resourceClass, $panel->getId(), Resource::class));
            }

            $resource = $this->resources->get($resourceClass);
            $routeBaseName = $resource->getRouteBaseName($panel);

            $prefix = $panelPath;
            $parentParams = [];

            foreach ($this->getAncestorLinks($resource) as [$parentResource, $childResource, $parentClass]) {
                if (! in_array($this->resources->getRegisteredClass($parentResource), $panel->getResources(), true)) {
                    throw new LogicException(sprintf('Resource "%s" nests under "%s", which panel "%s" does not register — register the parent on the panel.', $childResource::class, $parentClass, $panel->getId()));
                }

                $param = $childResource->getParentRouteParameterName();

                if ($param === 'record' || in_array($param, $parentParams, true)) {
                    throw new LogicException(sprintf('Nested resource "%s" derives the route parameter "{%s}", which collides with %s.', $childResource::class, $param, $param === 'record' ? 'the record parameter' : 'an ancestor parameter'));
                }

                $parentParams[] = $param;
                $prefix .= '/' . mb_trim($parentResource->getSlug(), '/') . '/{' . $param . '}';
            }

            $resourcePath = $prefix . '/' . mb_trim($resource->getSlug(), '/');
            $extraDefaults = $parentParams === [] ? [] : ['_sylament_parent_params' => $parentParams];

            foreach ($resource->getPages() as $key => $registration) {
                if (! is_subclass_of($registration->page, Page::class)) {
                    throw new LogicException(sprintf('The getPages() entry "%s" on resource "%s" is not a %s subclass.', $registration->page, $resourceClass, Page::class));
                }

                $path = '/' . mb_trim($resourcePath . '/' . mb_ltrim($registration->path, '/'), '/');
                $owner = sprintf('resource page %s (%s)', $registration->page, $resourceClass);

                $this->assertOwnRoutesLeavePathFree($own, $panel, $path, $owner);
                $this->addRoute($routes, $owners, $paths, $domain, $routeBaseName . '.' . $key, $path, $panel, $registration->page, $owner, $extraDefaults);
                $this->trackClassFile($routes, $registration->page);
            }

            $this->trackClassFile($routes, $resourceClass);
        }

        $home = $panel->generateRouteName('home');

        if (($rootPage = $panel->getRootPage()) !== null) {
            $this->claimRouteName($owners, $home, sprintf('the home route of panel "%s"', $panel->getId()));
            $routes->addAlias($home, $rootPage::getRouteName($panel));

            return;
        }

        $root = $this->findOwnGetRoute($own, $panelPath);

        if ($root === $home) {
            return;
        }

        $this->claimRouteName($owners, $home, sprintf('the home route of panel "%s"', $panel->getId()));

        if ($root !== null) {
            $routes->addAlias($home, $root);

            return;
        }

        $routes->add($home, new Route($panelPath, [
            '_controller' => RedirectToHomeController::class,
            '_sylament_panel' => $panel->getId(),
        ], methods: ['GET']));
    }

    /**
     * The login page, and the logout path a firewall's `logout.path` can name: SecurityBundle's listeners answer both
     * the `POST`s (`form_login` the login, the firewall's logout the logout) before routing reaches a controller, so the
     * logout route has none and takes only `POST`, which is how a logout stays out of reach of a link or an image.
     *
     * @param array<string, string> $owners
     * @param array<string, string> $paths
     */
    private function addAuthRoutes(RouteCollection $routes, RouteCollection $own, array &$owners, array &$paths, ?string $domain, Panel $panel, string $panelPath): void
    {
        $loginPath = '/' . mb_ltrim(mb_rtrim($panelPath, '/') . $panel->getLoginRouteSlug(), '/');
        $loginDefaults = ['_sylament_panel' => $panel->getId(), ...$this->getAuthActionDefaults($panel, 'login()', $panel->getLoginRouteAction(), LoginController::class)];

        if (isset($loginDefaults['_sylament_page'])) {
            $this->trackClassFile($routes, $loginDefaults['_sylament_page']);
        }

        $this->assertOwnRoutesLeavePathFree($own, $panel, $loginPath, 'the login page');
        $this->claimAuthRoute($owners, $paths, $domain, $panel, 'auth.login', $loginPath, ['GET', 'POST']);
        $routes->add($panel->generateRouteName('auth.login'), new Route($loginPath, $loginDefaults, methods: ['GET', 'POST']));

        $logoutPath = '/' . mb_ltrim(mb_rtrim($panelPath, '/') . '/logout', '/');

        $this->claimAuthRoute($owners, $paths, $domain, $panel, 'auth.logout', $logoutPath, ['POST']);
        $routes->add($panel->generateRouteName('auth.logout'), new Route($logoutPath, ['_sylament_panel' => $panel->getId()], methods: ['POST']));
    }

    /**
     * The account pages and links the panel switches on, on `GET` alone: a page's own live requests go to the live route,
     * and a link is opened.
     *
     * @param array<string, string> $owners
     * @param array<string, string> $paths
     */
    private function addAccountRoutes(RouteCollection $routes, RouteCollection $own, array &$owners, array &$paths, ?string $domain, Panel $panel, string $panelPath): void
    {
        foreach ($this->getAccountMounts($panel) as $name => [$slug, $defaults]) {
            $path = '/' . implode('/', array_filter(explode('/', $panelPath . $slug), static fn(string $segment): bool => $segment !== ''));

            if (isset($defaults['_sylament_page'])) {
                $this->assertPagePlaceholdersMount($path, $defaults['_sylament_page'], []);
                $this->trackClassFile($routes, $defaults['_sylament_page']);
            }

            $this->assertOwnRoutesLeavePathFree($own, $panel, $path, sprintf('the %s route', $name));
            $this->claimAuthRoute($owners, $paths, $domain, $panel, $name, $path, ['GET']);
            $routes->add($panel->generateRouteName($name), new Route($path, ['_sylament_panel' => $panel->getId(), ...$defaults], methods: ['GET']));
        }
    }

    /**
     * @return array<string, array{string, array{_controller: string|array<array-key, mixed>, _sylament_page?: class-string<Page>}}> route name => its path below the panel's, and its defaults
     */
    private function getAccountMounts(Panel $panel): array
    {
        $mounts = [];

        if ($panel->hasPasswordReset()) {
            $prefix = $panel->getPasswordResetRoutePrefix();
            $mounts['auth.password-reset.request'] = [$prefix . $panel->getRequestPasswordResetRouteSlug(), $this->getAuthActionDefaults($panel, 'passwordReset() request', $panel->getRequestPasswordResetRouteAction(), GuestPageController::class)];
            $mounts['auth.password-reset.reset'] = [$prefix . $panel->getResetPasswordRouteSlug(), $this->getAuthActionDefaults($panel, 'passwordReset() reset', $panel->getResetPasswordRouteAction(), GuestPageController::class)];
        }

        if ($panel->hasRegistration()) {
            $mounts['auth.register'] = [$panel->getRegistrationRouteSlug(), $this->getAuthActionDefaults($panel, 'registration()', $panel->getRegistrationRouteAction(), GuestPageController::class)];
        }

        if ($panel->hasProfile()) {
            $page = (string) $panel->getProfilePage();

            if (! is_subclass_of($page, Page::class)) {
                throw new LogicException(sprintf('The profile() page "%s" on panel "%s" is not a %s subclass.', $page, $panel->getId(), Page::class));
            }

            $mounts['auth.profile'] = [$page::getRoutePath(), ['_controller' => PageController::class, '_sylament_page' => $page]];
        }

        if ($panel->hasEmailVerification()) {
            $prefix = $panel->getEmailVerificationRoutePrefix();
            $mounts['auth.email-verification.prompt'] = [$prefix . $panel->getEmailVerificationPromptRouteSlug(), $this->getAuthActionDefaults($panel, 'emailVerification() prompt', $panel->getEmailVerificationPromptRouteAction(), PageController::class)];
            $mounts['auth.email-verification.verify'] = [$prefix . $panel->getEmailVerificationRouteSlug(), ['_controller' => EmailVerificationController::class]];
        }

        if ($panel->hasEmailChangeVerification()) {
            $prefix = $panel->getEmailChangeVerificationRoutePrefix();
            $mounts['auth.email-change-verification.verify'] = [$prefix . $panel->getEmailChangeVerificationRouteSlug(), ['_controller' => EmailChangeVerificationController::class]];
            $mounts['auth.email-change-verification.block-verification'] = [$prefix . $panel->getEmailChangeVerificationRouteSlug('/block'), ['_controller' => BlockEmailChangeVerificationController::class]];
        }

        return $mounts;
    }

    /**
     * @param string                                      $call           the panel method that takes the action
     * @param string|Closure|array<array-key, mixed>|null $action
     * @param class-string                                $pageController the controller that answers an action naming a page
     *
     * @return array{_controller: string|array<array-key, mixed>, _sylament_page?: class-string<Page>}
     */
    private function getAuthActionDefaults(Panel $panel, string $call, string|Closure|array|null $action, string $pageController): array
    {
        if (! is_string($action) && ! is_array($action)) {
            throw new LogicException(sprintf('The %s action of panel "%s" has to name a page class or a controller: a Closure cannot be kept in a cached route.', $call, $panel->getId()));
        }

        return is_string($action) && is_subclass_of($action, Page::class)
            ? ['_controller' => $pageController, '_sylament_page' => $action]
            : ['_controller' => $action];
    }

    /**
     * Throws for a panel that switches an account page on without a package the page cannot work without, so that it is
     * met when the routes load, not by the first user of the page.
     */
    private function assertAccountPagesHavePackages(Panel $panel): void
    {
        $sending = array_filter([
            'passwordReset()' => $panel->hasPasswordReset(),
            'emailVerification()' => $panel->hasEmailVerification(),
            'emailChangeVerification()' => $panel->hasEmailChangeVerification(),
        ]);
        $calls = array_filter(['registration()' => $panel->hasRegistration(), 'profile()' => $panel->hasProfile()]) + $sending;

        foreach ([
            [$this->hasSecurityBundle, $calls, 'works on the users of a firewall: install symfony/security-bundle and register it'],
            [$this->rateLimiterBuilder instanceof Closure, $calls, 'limits its attempts: install symfony/rate-limiter and leave framework.rate_limiter enabled'],
            [$this->mailer instanceof Closure, $sending, 'sends emails: install symfony/mailer and leave framework.mailer enabled'],
        ] as [$isAvailable, $needing, $reason]) {
            if (! $isAvailable && $needing !== []) {
                throw new LogicException(sprintf('Panel "%s" calls %s, which %s, or remove the call.', $panel->getId(), array_key_first($needing), $reason));
            }
        }
    }

    /**
     * @param array<string, string> $owners
     * @param array<string, string> $paths
     * @param list<string>          $methods
     */
    private function claimAuthRoute(array &$owners, array &$paths, ?string $domain, Panel $panel, string $name, string $path, array $methods): void
    {
        $owner = sprintf('the %s route of panel "%s"', $name, $panel->getId());

        $this->claimRouteName($owners, $panel->generateRouteName($name), $owner);

        foreach ($methods as $method) {
            $pathKey = $method . ' ' . mb_strtolower($domain ?? '') . $path;

            if (isset($paths[$pathKey])) {
                throw new LogicException(sprintf('%s and %s both mount at "%s" on panel "%s"; give one a different slug.', $paths[$pathKey], $owner, $path, $panel->getId()));
            }

            $paths[$pathKey] = $owner;
        }
    }

    /**
     * The routes the panel's `routes()` closures add, each handed a `RoutingConfigurator` over the
     * panel's own collection, then named, mounted and marked as the panel's.
     *
     * @param array<string, string> $owners
     */
    private function loadOwnRoutes(Panel $panel, string $panelPath, array &$owners): RouteCollection
    {
        $routes = new RouteCollection();

        foreach ($panel->getRoutes() as $closure) {
            $file = new ReflectionFunction($closure)->getFileName();

            if ($file === false) {
                throw new LogicException(sprintf('A routes() closure of panel "%s" is declared in no file, so its routes could not be tracked for the router cache.', $panel->getId()));
            }

            $panel->evaluate($closure, typedInjections: [
                RoutingConfigurator::class => new RoutingConfigurator($routes, $this->routeFileLoader, $file, $file, $this->environment),
            ]);

            $routes->addResource(new FileResource($file));
        }

        $routes->addNamePrefix($panel->generateRouteName(''));
        $routes->addDefaults(['_sylament_panel' => $panel->getId()]);

        foreach ($routes->all() as $name => $route) {
            $path = $route->getPath();
            $route->setPath($path === '/' ? $panelPath : '/' . mb_ltrim(mb_rtrim($panelPath, '/') . $path, '/'));

            $this->claimRouteName($owners, $name, sprintf('a routes() closure of panel "%s"', $panel->getId()));
        }

        return $routes;
    }

    /**
     * A route of the panel's own and a page answering one method at one path leave one of them
     * unreachable, whichever the router meets first, so the pair is refused.
     */
    private function assertOwnRoutesLeavePathFree(RouteCollection $own, Panel $panel, string $path, string $ownerDescription): void
    {
        $name = $this->findOwnGetRoute($own, $path);

        if ($name !== null) {
            throw new LogicException(sprintf('The route "%s" a routes() closure of panel "%s" mounts answers GET at "%s", where %s is mounted: give it another path or method.', $name, $panel->getId(), $path, $ownerDescription));
        }
    }

    /**
     * The name of the first route of the panel's own answering `GET` at the path.
     */
    private function findOwnGetRoute(RouteCollection $own, string $path): ?string
    {
        foreach ($own->all() as $name => $route) {
            if ($route->getPath() === $path && ($route->getMethods() === [] || in_array('GET', $route->getMethods(), true))) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $owners
     */
    private function claimRouteName(array &$owners, string $name, string $ownerDescription): void
    {
        if (isset($owners[$name])) {
            throw new LogicException(sprintf('The route name "%s" is already mounted by %s — %s derives the same name.', $name, $owners[$name], $ownerDescription));
        }

        $owners[$name] = $ownerDescription;
    }

    /**
     * The parent → child links above a resource, root-first: every level of the
     * nesting a path has to walk down before it reaches the resource's own slug,
     * each with the class the child names its parent by.
     *
     * @return list<array{Resource, Resource, class-string<Resource>}>
     */
    private function getAncestorLinks(Resource $resource): array
    {
        $links = [];
        $child = $resource;

        while (($registration = $child->getParentResourceRegistration()) instanceof ParentResourceRegistration) {
            $parent = $this->resources->get($registration->parentResource);

            array_unshift($links, [$parent, $child, $registration->parentResource]);

            $child = $parent;
        }

        return $links;
    }

    /**
     * @param array<string, string>                            $owners        route name => the mount that claimed it, accumulated across panels
     * @param array<string, string>                            $paths         method, host and path => the mount that holds it, accumulated across panels
     * @param class-string<Page>                               $pageClass
     * @param array{_sylament_parent_params?: list<string>}     $extraDefaults
     */
    private function addRoute(RouteCollection $routes, array &$owners, array &$paths, ?string $domain, string $name, string $path, Panel $panel, string $pageClass, string $ownerDescription, array $extraDefaults = []): void
    {
        $this->claimRouteName($owners, $name, $ownerDescription);

        $pathKey = 'GET ' . mb_strtolower($domain ?? '') . $path;

        if (isset($paths[$pathKey])) {
            throw new LogicException(sprintf('%s and %s both mount at "%s" on panel "%s"; give one a different $slug or $routePath.', $paths[$pathKey], $ownerDescription, $path, $panel->getId()));
        }

        $paths[$pathKey] = $ownerDescription;

        $this->assertPagePlaceholdersMount($path, $pageClass, $extraDefaults['_sylament_parent_params'] ?? []);

        $routes->add($name, new Route($path, [
            '_controller' => PageController::class,
            '_sylament_panel' => $panel->getId(),
            '_sylament_page' => $pageClass,
            ...$extraDefaults,
        ], requirements: $this->getRecordPlaceholderRequirements($path), methods: ['GET']));
    }

    /**
     * The requirement a mounted path declares for its record placeholder: one
     * whose own path segment carries on in static text opening on a compiler
     * separator takes `[^/]+`, since the compiler's default pattern excludes
     * that separator and a key may spell it. A segment carrying a second
     * placeholder behind `{record}` keeps the compiler's default, which splits
     * the segment between the two. The pattern has to stay greedy: a possessive
     * one never gives the trailing static text back, so it generates a URL that
     * then matches nothing.
     *
     * @return array<string, string>
     */
    private function getRecordPlaceholderRequirements(string $path): array
    {
        $placeholder = '{record}';
        $position = mb_strpos($path, $placeholder);

        if ($position === false) {
            return [];
        }

        $following = mb_substr($path, $position + mb_strlen($placeholder));

        if (preg_match('#^([^/{])[^/{]*(?:/|$)#', $following, $matches) !== 1) {
            return [];
        }

        return str_contains(RouteCompiler::SEPARATORS, $matches[1])
            ? ['record' => '[^/]+']
            : [];
    }

    /**
     * Every placeholder of a mounted path has to reach the page: through a
     * `mount()` parameter, through a public property the component hydrates, or
     * as a parent key the loader folds in itself. Otherwise ux paints the
     * leftover onto the live root as a stray HTML attribute and nothing reports
     * it.
     *
     * @param class-string<Page> $pageClass
     * @param list<string>       $parentParams the keys this mount threads itself
     */
    private function assertPagePlaceholdersMount(string $path, string $pageClass, array $parentParams): void
    {
        if (preg_match_all('/\{([^}]+)\}/', $path, $matches) === 0) {
            return;
        }

        $reflection = new ReflectionClass($pageClass);
        $mountParameters = $reflection->hasMethod('mount')
            ? array_map(static fn(ReflectionParameter $parameter): string => $parameter->getName(), $reflection->getMethod('mount')->getParameters())
            : [];

        foreach ($matches[1] as $parameter) {
            if (in_array($parameter, $parentParams, true)) {
                continue;
            }

            if (in_array($parameter, $mountParameters, true)) {
                continue;
            }

            if ($reflection->hasProperty($parameter) && $reflection->getProperty($parameter)->isPublic()) {
                continue;
            }

            throw new LogicException(sprintf('Page "%s" is mounted at "%s" with the route parameter "{%s}" its mount() does not declare and no public property of that name accepts.', $pageClass, $path, $parameter));
        }
    }

    /**
     * @param class-string $class
     */
    private function trackClassFile(RouteCollection $routes, string $class): void
    {
        $file = new ReflectionClass($class)->getFileName();

        if ($file !== false) {
            $routes->addResource(new FileResource($file));
        }
    }

    /**
     * The one route that serves every live request of a panel page, under the page's own path: its prefix admits only
     * a path under a panel's path, so it never claims an application URL that merely holds the segment, and admits
     * every path once a panel sits at the root.
     *
     * @param list<string> $panelPaths every panel's path, without its slashes
     */
    private function createLiveRoute(array $panelPaths): Route
    {
        $segment = preg_quote(self::LIVE_SEGMENT, '#');
        $requirement = in_array('', $panelPaths, true)
            ? '(?:.+/)?' . $segment
            : '(?:' . implode('|', array_map(static fn(string $path): string => preg_quote($path, '#'), $panelPaths)) . ')(?:/.+)?/' . $segment;

        return new Route(
            '/{' . self::LIVE_PREFIX . '}/{_live_component}/{_live_action}',
            ['_live_action' => 'get'],
            [self::LIVE_PREFIX => $requirement],
        );
    }
}
