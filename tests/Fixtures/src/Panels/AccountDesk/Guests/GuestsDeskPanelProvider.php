<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;

/**
 * A panel on the account desk's firewall that offers a registration alone, with neither a login page nor an email
 * verification, on a page that records its hooks, and marks the positions around that page's form.
 */
final class GuestsDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guests-desk')
            ->path('guests-desk')
            ->registration(RecordingRegister::class)
            ->renderHook(PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE))
            ->renderHook(PanelsRenderHook::AUTH_REGISTER_FORM_AFTER, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::AUTH_REGISTER_FORM_AFTER))
            ->pages([AccountHomePage::class]);
    }
}
