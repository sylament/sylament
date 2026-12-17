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

    private readonly RouterInterface $router;

    /**
     * @param array<string, string> $bundles     the `kernel.bundles` parameter: each bundle's name => its class
     * @param Security|null         $security    the firewalls, null without SecurityBundle
     * @param AccessMapInterface|null $accessMap the `access_control` rules, null without SecurityBundle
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

        $request = Request::create('http://' . ($host ?? 'localhost') . $path, $method);
        $this->matchRoute($request);

        $firewall = $this->security->getFirewallConfig($request);
        [$attributes] = $this->accessMap->getPatterns($request);

        return new RequestAccess(
            $method,
            $path,
            $firewall?->getName(),
            $firewall?->isSecurityEnabled() ?? false,
            $attributes === null ? null : array_values(array_map(static fn(mixed $attribute): string => $attribute instanceof Stringable ? 'allow_if ' . $attribute : (is_scalar($attribute) ? (string) $attribute : get_debug_type($attribute)), $attributes)),
        );
    }

    /**
     * The path of the panel's home page, which the panel's own path names.
     */
    public function getHomePath(Panel $panel): string
    {
        return '/' . mb_trim($panel->getPath(), '/');
    }

    /**
     * The path of the panel's login page, which the panel's path and login slug name.
     */
    public function getLoginPath(Panel $panel): string
    {
        return '/' . mb_ltrim(mb_rtrim($this->getHomePath($panel), '/') . $panel->getLoginRouteSlug(), '/');
    }

    /**
     * A path a request for the route can take, each placeholder filled with its default or a sample, null when the sample
     * does not meet the placeholder's requirement.
     */
    public function getSamplePath(Route $route): ?string
    {
        $failed = false;
        $path = preg_replace_callback('/\{(\w+)\}/', static function (array $match) use ($route, &$failed): string {
            $default = $route->getDefault($match[1]);
            $value = is_scalar($default) ? (string) $default : '1';
            $requirement = $route->getRequirement($match[1]);

            if ($requirement !== null && preg_match('#^(?:' . $requirement . ')$#', $value) !== 1) {
                $failed = true;
            }

            return $value;
        }, $route->getPath());

        return ($failed || $path === null) ? null : $path;
    }

    /**
     * Sets the route's attributes on the request when a route answers it, as the router listener does; a request no route
     * answers keeps none, so a rule keyed on one never matches it, as for a 404.
     */
    private function matchRoute(Request $request): void
    {
        $context = $this->router->getContext();
        $requestContext = clone $context;
        $requestContext->setHost($request->getHost());
        $requestContext->setMethod($request->getMethod());
        $this->router->setContext($requestContext);

        try {
            $request->attributes->add($this->router instanceof RequestMatcherInterface ? $this->router->matchRequest($request) : $this->router->match($request->getPathInfo()));
        } catch (RoutingException) {
        } finally {
            $this->router->setContext($context);
        }
    }
}
