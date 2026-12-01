<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Makers;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Infrastructure\WorkerDirectory;

/**
 * A panel that discovers its resources and pages under the worker directory a maker case writes to, so the
 * makers meet a panel with discovery and put what they generate where it looks, never in the fixture tree.
 */
final class MakersPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $source = WorkerDirectory::path() . '/storage/makers/src/Sylament/Makers';

        return $panel
            ->id('makers')
            ->path('makers')
            ->discoverResources(in: $source . '/Resources', for: 'App\Sylament\Makers\Resources')
            ->discoverPages(in: $source . '/Pages', for: 'App\Sylament\Makers\Pages');
    }
}
