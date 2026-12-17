<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel at the site's root, on a domain of its own, `root-desk.localhost`, which no other test sends.
 */
final class RootDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('root-desk')
            ->path('')
            ->domain('root-desk.localhost')
            ->pages([RootDeskPage::class]);
    }
}
