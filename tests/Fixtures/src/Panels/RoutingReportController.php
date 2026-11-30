<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Closure;
use LogicException;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * The action of a panel's own `reports` route, which {@see self::routes()} hands a panel's
 * `routes()` from a file other than its provider's, and of the `overview` route
 * {@see RoutingRootPanelProvider} mounts at its panel's root: it prints the year, the route it was
 * reached through, the current panel and a link to the two-domain panel's dashboard.
 */
#[AsController]
final readonly class RoutingReportController
{
    public function __construct(
        private CurrentPanel $currentPanel,
        private PanelRegistry $panels,
    ) {
    }

    public function __invoke(Request $request, int $year): Response
    {
        $domains = $this->panels->get('routing-domains') ?? throw new LogicException('The routing-domains panel is not registered.');

        return new Response(sprintf(
            '<p class="report">%d</p><p class="route">%s</p><p class="panel">%s</p><a href="%s">Domains</a>',
            $year,
            $request->attributes->getString('_route'),
            $this->currentPanel->get()?->getId(),
            $domains->route('pages.dashboard', absolute: false),
        ));
    }

    public static function routes(): Closure
    {
        return static function (RoutingConfigurator $routes): void {
            $routes->add('reports', '/reports/{year}')->controller(self::class)->methods(['GET']);
        };
    }
}
