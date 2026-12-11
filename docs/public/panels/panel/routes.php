<?php

declare(strict_types=1);

namespace App\Panels;

use App\Controller\YearlyReportController;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class AnalyticsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('analytics')
            ->path('analytics')
            ->routes(function (RoutingConfigurator $routes): void {
                $routes->add('yearly-report', '/reports/{year}')
                    ->controller(YearlyReportController::class);
            });
    }
}

return AnalyticsPanelProvider::class;
