<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\Pages\HookedSimplePage;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;

/**
 * A panel whose own hooks mark every position the document and the two layouts render, one more
 * at the body's start for its hooked page and one at the content's start for the garden
 * resource, and a `fixture::panel` hook its pages and relation manager render from partials.
 */
final class RenderHooksPanelProvider extends PanelProvider
{
    /**
     * @var list<string>
     */
    public const array POSITIONS = [
        PanelsRenderHook::HEAD_START,
        PanelsRenderHook::STYLES_BEFORE,
        PanelsRenderHook::STYLES_AFTER,
        PanelsRenderHook::SCRIPTS_BEFORE,
        PanelsRenderHook::SCRIPTS_AFTER,
        PanelsRenderHook::HEAD_END,
        PanelsRenderHook::BODY_START,
        PanelsRenderHook::TOPBAR_BEFORE,
        PanelsRenderHook::TOPBAR_AFTER,
        PanelsRenderHook::LAYOUT_START,
        PanelsRenderHook::CONTENT_BEFORE,
        PanelsRenderHook::CONTENT_START,
        PanelsRenderHook::CONTENT_END,
        PanelsRenderHook::CONTENT_AFTER,
        PanelsRenderHook::FOOTER,
        PanelsRenderHook::LAYOUT_END,
        PanelsRenderHook::SIMPLE_LAYOUT_START,
        PanelsRenderHook::SIMPLE_LAYOUT_END,
        PanelsRenderHook::BODY_END,
    ];

    public function panel(Panel $panel): Panel
    {
        $panel
            ->id('render-hooks')
            ->path('render-hooks')
            ->pages([HookedPage::class, HookedSimplePage::class])
            ->resources([GardenResource::class])
            ->renderHook(PanelsRenderHook::BODY_START, static fn (): string => self::marker('panel scoped'), scopes: HookedPage::class)
            ->renderHook(PanelsRenderHook::CONTENT_START, static fn (): string => self::marker('garden resource'), scopes: GardenResource::class)
            ->renderHook('fixture::panel', static fn (): string => '<p class="fixture-panel-hook">render-hooks</p>');

        foreach (self::POSITIONS as $position) {
            $panel->renderHook($position, static fn (): string => self::marker($position));
        }

        return $panel;
    }

    public static function marker(string $name): string
    {
        return '<template data-fixture-hook="' . $name . '"></template>';
    }
}
