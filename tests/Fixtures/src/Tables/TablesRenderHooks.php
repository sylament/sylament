<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Twig\TablesRenderHook;

/**
 * The tables area's app-wide hooks, each scoped to the hooked host, so no other table shows them: a pair around the
 * toolbar, and a header cell replacing each column's, named after the column it is handed.
 */
final class TablesRenderHooks extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(TablesRenderHook::TOOLBAR_BEFORE, static fn (): string => '<p class="fixture-table-hook">toolbar before</p>', scopes: HookedLarderJarTable::class);
        $view->registerRenderHook(TablesRenderHook::TOOLBAR_AFTER, static fn (): string => '<p class="fixture-table-hook">toolbar after</p>', scopes: HookedLarderJarTable::class);

        $view->registerRenderHook(TablesRenderHook::HEADER_CELL, static fn (array $data): string => '<th class="fixture-header-cell">' . ($data['column'] instanceof Column ? htmlspecialchars($data['column']->getName()) : '') . '</th>', scopes: HookedLarderJarTable::class);
    }
}
