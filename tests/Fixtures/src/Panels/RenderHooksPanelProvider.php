<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\Pages\HookedSimplePage;
use Sylament\Tests\Fixtures\Panels\Pages\TabledGardensPage;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A panel whose own hooks mark every position the document, the two layouts and the shell render, the page
 * chrome's for its hooked page and the simple page's for its hooked simple page, one more at the body's start for
 * its hooked page and one at the content's start for the garden resource, and a `fixture::panel` hook its pages and
 * relation manager render from partials.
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
        PanelsRenderHook::TOPBAR_START,
        PanelsRenderHook::TOPBAR_LOGO_BEFORE,
        PanelsRenderHook::TOPBAR_LOGO_AFTER,
        PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
        PanelsRenderHook::GLOBAL_SEARCH_START,
        PanelsRenderHook::GLOBAL_SEARCH_END,
        PanelsRenderHook::GLOBAL_SEARCH_AFTER,
        PanelsRenderHook::USER_MENU_BEFORE,
        PanelsRenderHook::USER_MENU_AFTER,
        PanelsRenderHook::TOPBAR_END,
        PanelsRenderHook::TOPBAR_AFTER,
        PanelsRenderHook::LAYOUT_START,
        PanelsRenderHook::SIDEBAR_START,
        PanelsRenderHook::SIDEBAR_LOGO_BEFORE,
        PanelsRenderHook::SIDEBAR_LOGO_AFTER,
        PanelsRenderHook::SIDEBAR_NAV_START,
        PanelsRenderHook::SIDEBAR_NAV_END,
        PanelsRenderHook::SIDEBAR_FOOTER,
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

    /**
     * The page chrome's positions, marked for the hooked page alone.
     *
     * @var list<string>
     */
    public const array PAGE_POSITIONS = [
        PanelsRenderHook::PAGE_START,
        PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE,
        PanelsRenderHook::PAGE_HEADER_HEADING_AFTER,
        PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
        PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
        PanelsRenderHook::PAGE_END,
    ];

    /**
     * The simple page's positions, marked for the hooked simple page alone.
     *
     * @var list<string>
     */
    public const array SIMPLE_PAGE_POSITIONS = [
        PanelsRenderHook::SIMPLE_PAGE_START,
        PanelsRenderHook::SIMPLE_PAGE_END,
    ];

    public function panel(Panel $panel): Panel
    {
        $panel
            ->id('render-hooks')
            ->path('render-hooks')
            ->pages([HookedPage::class, HookedSimplePage::class, TabledGardensPage::class])
            ->resources([GardenResource::class])
            ->renderHook(PanelsRenderHook::BODY_START, static fn (): string => self::marker('panel scoped'), scopes: HookedPage::class)
            ->renderHook(PanelsRenderHook::CONTENT_START, static fn (): string => self::marker('garden resource'), scopes: GardenResource::class)
            ->renderHook('fixture::panel', static fn (): string => '<p class="fixture-panel-hook">render-hooks</p>');

        foreach (self::POSITIONS as $position) {
            $panel->renderHook($position, static fn (): string => self::marker($position));
        }

        foreach (self::PAGE_POSITIONS as $position) {
            $panel->renderHook($position, static fn (): string => self::marker($position), scopes: HookedPage::class);
        }

        foreach (self::SIMPLE_PAGE_POSITIONS as $position) {
            $panel->renderHook($position, static fn (): string => self::marker($position), scopes: HookedSimplePage::class);
        }

        return $panel;
    }

    public static function marker(string $name): string
    {
        return '<template data-fixture-hook="' . $name . '"></template>';
    }

    /**
     * @return list<string> the names of the markers inside the scope, in document order
     */
    public static function markers(Crawler $scope): array
    {
        return $scope->filter('[data-fixture-hook]')->each(static fn (Crawler $hook): string => (string) $hook->attr('data-fixture-hook'));
    }

    /**
     * @return list<string> the markers matching `$hooks` inside the scope and every element matching `$element`, in
     *                      document order, an element read as its selector
     */
    public static function markersAround(Crawler $scope, string $element, string $hooks = '[data-fixture-hook]'): array
    {
        return $scope->filter($hooks . ', ' . $element)->each(static fn (Crawler $node): string => $node->attr('data-fixture-hook') ?? $element);
    }
}
