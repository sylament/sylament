<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tests\Fixtures\Panels\Pages\BandedPlainPage;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\Pages\TabledGardensPage;
use Sylament\Tests\Fixtures\Panels\Pages\TopBandedPlainPage;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListGardens;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ManageLarderJars;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;

/**
 * The panels area's app-wide hooks, each scoped so only the pages a test reads show it: one for the hooked page, the
 * band's positions for the two banded plain pages, the table positions of a list page, a related-records page, a
 * custom page on the table variant and a relation manager for each of them, and the header's for a scope no page has.
 */
final class ScopedRenderHooks extends RenderHookProvider
{
    /**
     * A scope no page has, which a test hands a bare `Header` render.
     */
    public const string HEADER_SCOPE = 'fixture-header';

    /**
     * @var list<string>
     */
    public const array SUB_NAVIGATION_POSITIONS = [
        PanelsRenderHook::PAGE_SUB_NAVIGATION_MOBILE_MENU_BEFORE,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_MOBILE_MENU_AFTER,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_START_BEFORE,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_START_AFTER,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_TOP_BEFORE,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_TOP_AFTER,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_SIDEBAR_AFTER,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_END_BEFORE,
        PanelsRenderHook::PAGE_SUB_NAVIGATION_END_AFTER,
    ];

    /**
     * @var list<string>
     */
    public const array HEADER_POSITIONS = [
        PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE,
        PanelsRenderHook::PAGE_HEADER_HEADING_AFTER,
        PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
        PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
    ];

    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(PanelsRenderHook::BODY_START, static fn (): string => RenderHooksPanelProvider::marker('app-wide scoped'), scopes: HookedPage::class);

        foreach (self::SUB_NAVIGATION_POSITIONS as $position) {
            $view->registerRenderHook($position, static fn (): string => RenderHooksPanelProvider::marker($position), scopes: [BandedPlainPage::class, TopBandedPlainPage::class]);
        }

        foreach ([PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE, PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER] as $position) {
            $view->registerRenderHook($position, static fn (): string => RenderHooksPanelProvider::marker($position), scopes: [ListGardens::class, ManageLarderJars::class, TabledGardensPage::class]);
        }

        foreach ([PanelsRenderHook::RESOURCE_RELATION_MANAGER_BEFORE, PanelsRenderHook::RESOURCE_RELATION_MANAGER_AFTER] as $position) {
            $view->registerRenderHook($position, static fn (): string => RenderHooksPanelProvider::marker($position), scopes: SeedlingsRelationManager::class);
        }

        foreach (self::HEADER_POSITIONS as $position) {
            $view->registerRenderHook($position, static fn (): string => RenderHooksPanelProvider::marker($position), scopes: self::HEADER_SCOPE);
        }
    }
}
