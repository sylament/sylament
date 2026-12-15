<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\ArbourResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArbourSeedlingResource;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `decorated_components` environment's panel of a decorated resource, registered by the class it decorates, and a resource nested under it.
 */
#[When(env: 'decorated_components')]
final class DecoratedResourcesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('decorated-resources')
            ->path('decorated-resources')
            ->resources([
                ArbourResource::class,
                ArbourSeedlingResource::class,
            ]);
    }
}
