<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use LogicException;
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
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * The sources of a security check as the panels' runner wires them in the kernel under test: its router, its firewalls
 * and its `access_control`, over the panels the test hands over.
 */
final class SecurityCheckContext
{
    /**
     * @param array<string, string>|null $bundles the `kernel.bundles` parameter, from the container when null
     */
    public static function of(ContainerInterface $container, ?PanelRegistry $panels = null, bool $withSecurity = true, ?array $bundles = null): PanelCheckContext
    {
        $project = WorkerDirectory::path() . '/storage/security-checks';
        $router = $container->get('router');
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
            accessMap: ($withSecurity && $accessMap instanceof AccessMapInterface) ? $accessMap : null,
        );
    }

    /**
     * @return list<Finding>
     */
    public static function findings(Check $check, ContainerInterface $container, ?PanelRegistry $panels = null, bool $withSecurity = true): array
    {
        return array_values([...$check->check(self::of($container, $panels, $withSecurity))]);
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
