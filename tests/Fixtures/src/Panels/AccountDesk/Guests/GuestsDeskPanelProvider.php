<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;

/**
 * A panel on the account desk's firewall that offers a registration, on a page that records its hooks, and a password
 * reset, with neither a login page nor an email verification, and marks the positions around the three pages' forms.
 */
final class GuestsDeskPanelProvider extends PanelProvider
{
    private const array POSITIONS = [
        PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE,
        PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_AFTER,
        PanelsRenderHook::AUTH_PASSWORD_RESET_RESET_FORM_BEFORE,
        PanelsRenderHook::AUTH_PASSWORD_RESET_RESET_FORM_AFTER,
        PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE,
        PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
    ];

    public function panel(Panel $panel): Panel
    {
        $panel
            ->id('guests-desk')
            ->path('guests-desk')
            ->registration(RecordingRegister::class)
            ->passwordReset()
            ->pages([AccountHomePage::class]);

        foreach (self::POSITIONS as $position) {
            $panel->renderHook($position, static fn(): string => RenderHooksPanelProvider::marker($position));
        }

        return $panel;
    }
}
