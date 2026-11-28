<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Pages\GreetingPage;
use Sylament\Tests\Fixtures\Panels\Resources\PanelNamingArticleResource;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A plugin taking the {@see HookLog} through its constructor: its `register()` adds the greeting page, the
 * panel-naming resource and a body-start hook reading `Greeting hook`, its `boot()` records `<panel id>: plugin boot`,
 * and the greeting page shows the greeting it is configured with.
 */
class GreetingPlugin extends Plugin
{
    private string $greeting = 'Hello';

    public function __construct(
        public readonly HookLog $hookLog,
    ) {
    }

    public function getId(): string
    {
        return 'greeting';
    }

    public function greeting(string $greeting): static
    {
        $this->greeting = $greeting;

        return $this;
    }

    public function getGreeting(): string
    {
        return $this->greeting;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->pages([GreetingPage::class])
            ->resources([PanelNamingArticleResource::class])
            ->renderHook(PanelsRenderHook::BODY_START, static fn (): string => 'Greeting hook');
    }

    public function boot(Panel $panel): void
    {
        $this->hookLog->record("{$panel->getId()}: plugin boot");
    }
}
