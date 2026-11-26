<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;

/**
 * The panels area's app-wide hook, scoped to the hooked page, so no other page's document shows it.
 */
final class ScopedRenderHooks extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(PanelsRenderHook::BODY_START, static fn (): string => RenderHooksPanelProvider::marker('app-wide scoped'), scopes: HookedPage::class);
    }
}
