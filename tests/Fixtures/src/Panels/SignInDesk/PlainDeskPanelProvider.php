<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A panel with a login page under the kernel's `main` firewall, which has no remember-me and no logout, to show the
 * login page and the user menu draw neither control then; a guest reaches its pages, and its user menu holds an item
 * that runs an action, one that asks for confirmation first and a hidden one, each recording its name in the hook log,
 * the first with the arguments it was mounted with, and an item that links.
 */
final class PlainDeskPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly HookLog $hookLog,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('plain-desk')
            ->path('plain-desk')
            ->login()
            ->userMenuItems([
                Action::make('ping')->label('Ping')->action(fn(array $arguments) => $this->hookLog->record('ping' . ($arguments === [] ? '' : ' ' . json_encode($arguments, JSON_THROW_ON_ERROR)))),
                Action::make('wipe')->label('Wipe')->requiresConfirmation()->action(fn() => $this->hookLog->record('wipe')),
                Action::make('secret')->label('Secret')->hidden()->action(fn() => $this->hookLog->record('secret')),
                Action::make('docs')->label('Docs')->url('/plain-desk/docs'),
            ])
            ->pages([DeskHomePage::class, SimpleDeskPage::class]);
    }
}
