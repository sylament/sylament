<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel without `emailVerification()`, so it holds nobody, that answers the asking desk's path with a page of its own
 * on `twin-desk.example.test`.
 */
final class AskingTwinPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('asking-twin')
            ->path('verified-desk-asking')
            ->domain('twin-desk.example.test')
            ->pages([AskingTwinPage::class]);
    }
}
