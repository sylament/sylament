<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use LogicException;
use Stringable;
use Sylament\Panels\Checks\PanelCheckContext;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\Finding;
use Sylament\Tests\Fixtures\Support\FixtureInstalledPackageReader;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\AttributesRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMap;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * The sources of a security check as the panels' runner wires them in the kernel under test: its router, its firewalls
 * and its `access_control`, over the panels the test hands over.
 */
final class SecurityCheckContext
{
    /**
     * @param array<string, string>|null $bundles the `kernel.bundles` parameter, from the container when null
     * @param list<AccessMapInterface>    $rules  rules tried before the kernel's own, a first match deciding as in `access_control`: `access_control` of two files cannot merge, so a case that needs a rule the fixture kernel lacks puts it first here
     */
    public static function of(ContainerInterface $container, ?PanelRegistry $panels = null, bool $withSecurity = true, ?array $bundles = null, array $rules = [], ?RouterInterface $router = null): PanelCheckContext
    {
        $project = WorkerDirectory::path() . '/storage/security-checks';
        $router ??= $container->get('router');
        $panels ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panels instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        $security = $container->get('security.helper');
        $accessMap = $container->get('security.access_map');

        return new PanelCheckContext(
            projectDirectory: $project,
            bundles: $bundles ?? self::bundlesOf($container),
            environment: 'test',
            isDebug: true,
            importMapConfigReader: new ImportMapConfigReader($project . '/importmap.php', new RemotePackageStorage($project . '/assets/vendor')),
            assetMapperRepository: new AssetMapperRepository([], $project),
            router: $router,
            installedPackageReader: FixtureInstalledPackageReader::of($project, []),
            panelRegistry: $panels,
            security: ($withSecurity && $security instanceof Security) ? $security : null,
            accessMap: ($withSecurity && $accessMap instanceof AccessMapInterface) ? self::prepend($rules, $accessMap) : null,
        );
    }

    /**
     * A rule on a path, built as SecurityBundle builds a `path` rule.
     */
    public static function pathRule(string $pattern, string $attribute): AccessMapInterface
    {
        return self::rule($attribute, new PathRequestMatcher($pattern));
    }

    /**
     * A rule on a route name, built as SecurityBundle builds a `route` rule: a pattern on the request's `_route` attribute.
     */
    public static function routeRule(string $pattern, string $attribute): AccessMapInterface
    {
        return self::rule($attribute, new AttributesRequestMatcher(['_route' => $pattern]));
    }

    /**
     * A rule whose matchers all have to match, as SecurityBundle's `ChainRequestMatcher` holds the keys of one rule
     * (`path` with `methods`, `ips`, `route`); an attribute that is a `Stringable` stands in for an `allow_if` expression.
     */
    public static function rule(string|Stringable $attribute, RequestMatcherInterface ...$matchers): AccessMapInterface
    {
        $map = new AccessMap();
        $map->add(count($matchers) === 1 ? $matchers[0] : new ChainRequestMatcher($matchers), [$attribute]);

        return $map;
    }

    /**
     * @param list<AccessMapInterface> $rules
     *
     * @return list<Finding>
     */
    public static function findings(Check $check, ContainerInterface $container, ?PanelRegistry $panels = null, bool $withSecurity = true, array $rules = []): array
    {
        return array_values([...$check->check(self::of($container, $panels, $withSecurity, rules: $rules))]);
    }

    /**
     * @param list<AccessMapInterface> $rules
     */
    private static function prepend(array $rules, AccessMapInterface $kernelMap): AccessMapInterface
    {
        return new readonly class ($rules, $kernelMap) implements AccessMapInterface {
            /**
             * @param list<AccessMapInterface> $rules
             */
            public function __construct(private array $rules, private AccessMapInterface $kernelMap) {}

            /**
             * @return array{0: array<mixed>|null, 1: string|null}
             */
            public function getPatterns(Request $request): array
            {
                foreach ($this->rules as $rule) {
                    $patterns = $rule->getPatterns($request);

                    if ($patterns[0] !== null) {
                        return $patterns;
                    }
                }

                return $this->kernelMap->getPatterns($request);
            }
        };
    }

    /**
     * @return array<string, string>
     */
    private static function bundlesOf(ContainerInterface $container): array
    {
        $parameter = $container->getParameter('kernel.bundles');
        $bundles = [];

        foreach (is_array($parameter) ? $parameter : [] as $name => $class) {
            if (is_string($name) && is_string($class)) {
                $bundles[$name] = $class;
            }
        }

        return $bundles;
    }
}
