<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Resources\PanelNamingArticleResource;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A panel greeting `Hello from A` through the {@see GreetingPlugin}, whose text inputs the {@see TemplateSwapPlugin}
 * swaps, and whose boot callback records `greeting-a: boot callback`; its `panel()` first reads what the
 * {@see BuildTimeRead} names.
 */
final class GreetingAPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly BuildTimeRead $buildTimeRead,
        private readonly ResourceRegistry $resources,
        private readonly HookLog $hookLog,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        if ($this->buildTimeRead->reads === BuildTimeRead::RESOURCE_PANEL) {
            $this->resources->get(PanelNamingArticleResource::class)->getPanel();
        }

        if ($this->buildTimeRead->reads === BuildTimeRead::PLUGIN_GET) {
            GreetingPlugin::get();
        }

        return $panel
            ->id('greeting-a')
            ->path('greeting-a')
            ->plugins([
                GreetingPlugin::make()->greeting('Hello from A'),
                TemplateSwapPlugin::make(),
            ])
            ->bootUsing(function (Panel $panel): void {
                $this->hookLog->record("{$panel->getId()}: boot callback");
            });
    }
}
