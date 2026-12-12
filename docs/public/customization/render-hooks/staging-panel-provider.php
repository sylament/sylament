<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;

final class RenderHookStagingPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('staging')
            ->path('staging')
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn(): string => '<span class="environment-badge">Staging</span>',
            );
    }
}

return RenderHookStagingPanelProvider::class;
