<?php

declare(strict_types=1);

namespace App\Twig;

use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;

final class AnnouncementRenderHookProvider extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(
            PanelsRenderHook::BODY_START,
            fn(): string => '<p class="announcement">The panel is read-only tonight from 22:00.</p>',
        );
    }
}

return AnnouncementRenderHookProvider::class;
