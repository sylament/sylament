<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;

/**
 * A panel with Sylament's login page, behind the fixture kernel's `signin_desk` firewall (`form_login`, a logout and
 * remember-me), whose `access_control` lets a guest reach the login page and an admin the rest; its user menu has two
 * groups of items.
 */
final class SignInDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('signin-desk')
            ->path('signin-desk')
            ->login()
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER))
            ->renderHook(PanelsRenderHook::USER_MENU_PROFILE_BEFORE, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::USER_MENU_PROFILE_BEFORE))
            ->renderHook(PanelsRenderHook::USER_MENU_PROFILE_AFTER, static fn(): string => RenderHooksPanelProvider::marker(PanelsRenderHook::USER_MENU_PROFILE_AFTER))
            ->userMenuItems([
                [Action::make('billing')->label('Billing')->url('/signin-desk/billing')->sort(5)],
                [Action::make('help')->label('Help')->url('/signin-desk/help')],
            ])
            ->pages([DeskHomePage::class, SecurePage::class, FreshPage::class]);
    }
}
