<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel serving the action-icons page whose own icons re-draw its edit row as the medium star and its delete row as the large one.
 */
final class RebrandedActionIconsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('action-icons-rebranded')
            ->path('action-icons-rebranded')
            ->icons([
                ActionsIconAlias::EDIT_ACTION_GROUPED => 'support:star-md',
                ActionsIconAlias::DELETE_ACTION_GROUPED => 'support:star-lg',
            ])
            ->pages([ActionIconsPage::class]);
    }
}
