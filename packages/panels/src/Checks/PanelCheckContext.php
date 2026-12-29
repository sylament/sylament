<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use LogicException;
use Stringable;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Commands\InstalledPackageReader;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMapInterface;

use function Sylament\Support\filled;

/**
 * The sources one run of the checks reads, the panels among them.
 *
 * @internal
 */
final class PanelCheckContext extends CheckContext
{
    /**
     * @var array<string, Panel>|null
     */
    private ?array $panels = null;

    private const string PROBE_ADDRESS = '192.0.2.1';

    private readonly RouterInterface $router;

    /**
     * @param array<string, string> $bundles     the `kernel.bundles` parameter: each bundle's name => its class
     * @param Security|null         $security    the firewalls, null without SecurityBundle
     * @param AccessMapInterface|null $accessMap the `access_control` rules, null without SecurityBundle
     * @param array<string, class-string> $userClasses each Doctrine entity provider's service id => its class
     * @param list<string>|string|null $trustedHosts the `kernel.trusted_hosts` parameter: a string or null when an environment variable gives it
     */
    public function __construct(
        string $projectDirectory,
        array $bundles,
        string $environment,
        bool $isDebug,
        ImportMapConfigReader $importMapConfigReader,
        AssetMapperRepository $assetMapperRepository,
        RouterInterface $router,
        InstalledPackageReader $installedPackageReader,
        private readonly PanelRegistry $panelRegistry,
        private readonly ?Security $security = null,
        private readonly ?AccessMapInterface $accessMap = null,
        private readonly array $userClasses = [],
        private readonly array|string|null $trustedHosts = [],
        private readonly bool $hasLockFactory = false,
    ) {
        parent::__construct($projectDirectory, $bundles, $environment, $isDebug, $importMapConfigReader, $assetMapperRepository, $router, $installedPackageReader);

        $this->router = $router;
    }

    /**
     * @throws LogicException when the context is not one the panels' runner built
     */
    public static function of(CheckContext $context): self
    {
        if (! $context instanceof self) {
            throw new LogicException(sprintf("A check that reads the panels needs a %s, which only the panels' check runner builds.", self::class));
        }

        return $context;
    }

    /**
     * @return array<string, Panel>
     */
    public function getPanels(): array
    {
        return $this->panels ??= $this->read('panels', 'The panels could not be built', $this->panelRegistry->all(...));
    }

    public function getRoutes(): RouteCollection
    {
        // The panels' route loader builds the panels, so a provider that throws is reported once, as the panels' failure.
        $this->getPanels();

        return parent::getRoutes();
    }

    /**
     * Whether the kernel's firewalls and `access_control` can be asked, which they cannot without SecurityBundle.
     */
    public function hasSecurity(): bool
    {
        return $this->security instanceof Security && $this->accessMap instanceof AccessMapInterface;
    }

    /**
     * What the firewall and the first matching `access_control` rule make of a request, null without SecurityBundle.
     * The request is matched through the router first, so its `_route` and the route's defaults are set as they are when
     * the firewall judges it, and a rule that keys on them is judged as it is there.
     */
    public function getRequestAccess(string $method, string $path, ?string $host = null): ?RequestAccess
    {
        if (! $this->security instanceof Security || ! $this->accessMap instanceof AccessMapInterface) {
            return null;
        }

        $request = $this->createProbe($method, $path, $host);
        $firewall = $this->security->getFirewallConfig($request);
        $logoutPath = $firewall?->getLogout()['path'] ?? null;
        [$attributes] = $this->accessMap->getPatterns($request);

        return new RequestAccess(
            $method,
            $path,
            $firewall?->getName(),
            $firewall?->isSecurityEnabled() ?? false,
            $attributes === null ? null : array_values(array_map(static fn(mixed $attribute): string => $attribute instanceof Stringable ? 'allow_if ' . $attribute : (is_scalar($attribute) ? (string) $attribute : get_debug_type($attribute)), $attributes)),
            is_string($logoutPath) && $logoutPath !== '' ? $logoutPath : null,
            $firewall?->isStateless() === false ? ($firewall->getContext() ?? $firewall->getName()) : null,
        );
    }

    /**
     * The keys of the authenticators of the firewall that answers a `GET` of the path, `login_throttling` among them;
     * empty without SecurityBundle or a firewall.
     *
     * @return list<string>
     */
    public function getFirewallAuthenticators(string $path, ?string $host): array
    {
        return array_values(array_filter($this->security?->getFirewallConfig($this->createProbe('GET', $path, $host))?->getAuthenticators() ?? [], is_string(...)));
    }

    /**
     * The entity class the provider of the firewall that answers a `GET` of the path loads; null without SecurityBundle
     * or a firewall, and for a provider that is no Doctrine entity provider.
     *
     * @return class-string|null
     */
    public function getFirewallUserClass(string $path, ?string $host): ?string
    {
        $provider = $this->security?->getFirewallConfig($this->createProbe('GET', $path, $host))?->getProvider();

        return $provider === null ? null : ($this->userClasses[$provider] ?? null);
    }

    /**
     * Whether `framework.trusted_hosts` names the hosts the application answers.
     */
    public function hasTrustedHosts(): bool
    {
        // A string is split as the kernel splits it.
        $patterns = is_string($this->trustedHosts) ? preg_split('/\s*+,\s*+(?![^{]*})/', $this->trustedHosts) : ($this->trustedHosts ?? []);

        // Security: an empty pattern matches every host, so one among named hosts opens the application to any.
        return $patterns !== false && $patterns !== [] && array_all($patterns, filled(...));
    }

    /**
     * Whether the application has the `lock.factory` through which the rate limiter counts one request at a time.
     */
    public function hasLockFactory(): bool
    {
        return $this->hasLockFactory;
    }

    /**
     * The routes the router holds under a name of the panel (`auth.login`, `home`), read from the route collection so an
     * import prefix is in their paths: the route itself or the alias that names it, once per locale of a localized import.
     *
     * @return list<Route>
     */
    public function getPanelRoutes(Panel $panel, string $name): array
    {
        return $this->getNamedRoutes($panel->generateRouteName($name));
    }

    /**
     * The panel's home routes on every domain it is served on, each read as {@see getPanelRoutes()} reads a route, and once
     * where two names lead to one URL.
     *
     * @return list<Route>
     */
    public function getPanelHomeRoutes(Panel $panel): array
    {
        $routes = [];

        foreach (count($panel->getDomains()) > 1 ? $panel->getDomains() : [null] as $domain) {
            $panel->registerRoutesForDomain($domain, function () use ($panel, &$routes): void {
                foreach ($this->getPanelRoutes($panel, 'home') as $route) {
                    $routes[$route->getHost() . $route->getPath()] ??= $route;
                }
            });
        }

        return array_values($routes);
    }

    /**
     * The route's path as a rule's pattern: its static parts quoted, each placeholder any segment, so the rule covers every
     * record of a record page and every locale of an import, and not the sample the probe filled in.
     */
    public function getPrefixPattern(Route $route): string
    {
        $parts = preg_split('/\{\w+\}/', $route->getPath()) ?: [];

        return '^' . implode('[^/]+', array_map(static fn(string $part): string => str_replace('\\-', '-', preg_quote($part, '#')), $parts));
    }

    /**
     * The URLs a firewall's path option (`logout.path`) stands for, which names a route or a path: each route the router
     * holds under the name, read as {@see getPanelRoutes()} reads a panel's, or the path itself on the host given.
     *
     * @return list<array{path: string, host: string|null}>
     */
    public function getFirewallPathUrls(string $routeOrPath, ?string $host = null): array
    {
        if (str_starts_with($routeOrPath, '/')) {
            return [['path' => $routeOrPath, 'host' => $host]];
        }

        return array_values(array_filter(array_map($this->getProbeUrl(...), $this->getNamedRoutes($routeOrPath))));
    }

    /**
     * @return list<Route>
     */
    private function getNamedRoutes(string $target): array
    {
        $routes = $this->getRoutes();
        $found = [];

        foreach ([...array_keys($routes->all()), ...array_keys($routes->getAliases())] as $routeName) {
            $route = ($routeName === $target || str_starts_with($routeName, $target . '.')) ? $routes->get($routeName) : null;

            if ($route instanceof Route && ($routeName === $target || $this->carriesLocale($route, mb_substr($routeName, mb_strlen($target) + 1)))) {
                $found[$routeName] = $route;
            }
        }

        return array_values($found);
    }

    /**
     * The path and host a request for the route can take, null when it cannot be fabricated: a placeholder of the path no
     * sample meets, or a host that holds a placeholder.
     *
     * @return array{path: string, host: string|null}|null
     */
    public function getProbeUrl(Route $route): ?array
    {
        return $this->getProbeUrls($route)[0] ?? null;
    }

    /**
     * The path and host of a request for the route in each locale its `{_locale}` placeholder lists, one for a route
     * without the placeholder, none when no request can be fabricated.
     *
     * @return list<array{path: string, host: string|null}>
     */
    public function getProbeUrls(Route $route): array
    {
        if (str_contains($route->getHost(), '{')) {
            return [];
        }

        $locales = str_contains($route->getPath(), '{_locale}') ? $this->getSampleValues($route, '_locale') : [null];
        $paths = array_filter(array_map(fn(?string $locale): ?string => $this->getSamplePath($route, $locale), $locales), is_string(...));

        return array_values(array_map(static fn(string $path): array => ['path' => $path, 'host' => $route->getHost() === '' ? null : $route->getHost()], $paths));
    }

    /**
     * A path a request for the route can take, each placeholder filled with the first of its samples, null when one has none.
     */
    public function getSamplePath(Route $route, ?string $locale = null): ?string
    {
        $failed = false;
        $path = preg_replace_callback('/\{(\w+)\}/', function (array $match) use ($route, $locale, &$failed): string {
            $value = ($match[1] === '_locale' ? $locale : null) ?? $this->getSampleValues($route, $match[1])[0] ?? null;
            $failed = $failed || $value === null;

            return $value ?? '';
        }, $route->getPath());

        return ($failed || $path === null) ? null : $path;
    }

    /**
     * Values that meet the placeholder's requirement: its default, then the words the requirement lists (`en|sk`), else a
     * number or a locale code where it has neither.
     *
     * @return list<string>
     */
    private function getSampleValues(Route $route, string $placeholder): array
    {
        $default = $route->getDefault($placeholder);
        $requirement = $route->getRequirement($placeholder);
        $words = preg_match('/^(?:\((?:\?:)?)?([\w-]+(?:\|[\w-]+)*)\)?$/', $requirement ?? '', $match) === 1 ? explode('|', $match[1]) : [];
        $values = [...(is_scalar($default) ? [(string) $default] : []), ...$words];

        return array_values(array_filter(
            array_unique($values === [] ? ['1', 'en', 'en_US'] : $values),
            static fn(string $value): bool => $requirement === null || preg_match('#^(?:' . $requirement . ')$#', $value) === 1,
        ));
    }

    /**
     * Whether the route carries the locale as its `_locale` default or a `_locale` requirement it meets, which a localized
     * import gives each route it names after a locale.
     */
    private function carriesLocale(Route $route, string $locale): bool
    {
        $requirement = $route->getRequirement('_locale');

        return $route->getDefault('_locale') === $locale || ($requirement !== null && preg_match('#^(?:' . $requirement . ')$#', $locale) === 1);
    }

    /**
     * A request as the firewall meets it, which its own rules and the first matching `access_control` rule judge.
     */
    private function createProbe(string $method, string $path, ?string $host): Request
    {
        // The routes' load failure is the routes' one, reported once, and not that of each check that asks.
        $this->getRoutes();

        // A client address of RFC 5737's documentation range, which no `ips` rule names, so the probe reads as a stranger.
        $request = Request::create('http://' . ($host ?? 'localhost') . $path, $method, server: ['REMOTE_ADDR' => self::PROBE_ADDRESS]);
        $this->matchRoute($request);

        return $request;
    }

    /**
     * Sets the route's attributes on the request when a route answers it, as the router listener does; a request no route
     * answers keeps none, so a rule keyed on one never matches it, as for a 404.
     */
    private function matchRoute(Request $request): void
    {
        try {
            $request->attributes->add($this->router instanceof RequestMatcherInterface ? $this->router->matchRequest($request) : $this->router->match($request->getPathInfo()));
        } catch (RoutingException) {
        }
    }
}
