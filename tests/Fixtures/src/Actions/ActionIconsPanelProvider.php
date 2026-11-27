<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel serving the action-icons page with no icons of its own, so its edit and delete actions draw the shipped ones or the application's.
 */
final class ActionIconsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('action-icons')
            ->path('action-icons')
            ->pages([ActionIconsPage::class]);
    }
}
