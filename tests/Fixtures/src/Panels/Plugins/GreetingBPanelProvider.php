<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A second panel greeting `Hello from B` through its own {@see GreetingPlugin}, with no template swap.
 */
final class GreetingBPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('greeting-b')
            ->path('greeting-b')
            ->plugin(GreetingPlugin::make()->greeting('Hello from B'));
    }
}
