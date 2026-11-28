<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `constructor_reading_provider` environment's provider whose constructor reads the panels when the
 * {@see BuildTimeRead} names it, which runs while the registry builds this very provider, before any `panel()`.
 */
#[When(env: 'constructor_reading_provider')]
final class ConstructorReadingPanelProvider extends PanelProvider
{
    public function __construct(PanelRegistry $registry, BuildTimeRead $buildTimeRead)
    {
        if ($buildTimeRead->reads === BuildTimeRead::PROVIDER_CONSTRUCTOR) {
            $registry->all();
        }
    }

    public function panel(Panel $panel): Panel
    {
        return $panel->id('constructor-reading')->path('constructor-reading');
    }
}
