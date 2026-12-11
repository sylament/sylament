<?php

declare(strict_types=1);

namespace App\Panels;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class ResourcesDiscoveryPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('catalog')
            ->path('catalog')
            ->discoverResources(
                in: __DIR__ . '/../Sylament/Catalog/Resources',
                for: 'App\Sylament\Catalog\Resources',
            )
            ->resources([
                PostResource::class,
            ]);
    }
}

return ResourcesDiscoveryPanelProvider::class;
