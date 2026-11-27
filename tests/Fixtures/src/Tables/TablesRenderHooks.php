<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Table;
use Sylament\Tables\Twig\TablesRenderHook;

/**
 * The tables area's app-wide hooks, each scoped to the hooked host, so no other table shows them: a pair around the
 * toolbar, one at each edge of the reorder trigger and the grouping selector, each naming its position, one before the
 * content printing the records, pagination and table it is handed, and a header cell replacing each column's, naming
 * the column and the reordering flag it is handed.
 */
final class TablesRenderHooks extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(TablesRenderHook::TOOLBAR_BEFORE, static fn (): string => '<p class="fixture-table-hook">toolbar before</p>', scopes: HookedLarderJarTable::class);
        $view->registerRenderHook(TablesRenderHook::TOOLBAR_AFTER, static fn (): string => '<p class="fixture-table-hook">toolbar after</p>', scopes: HookedLarderJarTable::class);

        foreach ([TablesRenderHook::TOOLBAR_REORDER_TRIGGER_BEFORE, TablesRenderHook::TOOLBAR_REORDER_TRIGGER_AFTER, TablesRenderHook::TOOLBAR_GROUPING_SELECTOR_BEFORE, TablesRenderHook::TOOLBAR_GROUPING_SELECTOR_AFTER] as $position) {
            $view->registerRenderHook($position, static fn (): string => '<p class="fixture-toolbar-hook">' . $position . '</p>', scopes: HookedLarderJarTable::class);
        }

        $view->registerRenderHook(TablesRenderHook::CONTENT_BEFORE, static fn (array $data): string => sprintf(
            '<p class="fixture-content-hook">%s records, pagination %s, host table %s</p>',
            is_countable($data['records']) ? count($data['records']) : 'no',
            var_export($data['hasPagination'], true),
            var_export($data['table'] instanceof Table && $data['table']->getLiveComponent() instanceof HookedLarderJarTable, true),
        ), scopes: HookedLarderJarTable::class);

        $view->registerRenderHook(TablesRenderHook::HEADER_CELL, static fn (array $data): string => '<th class="fixture-header-cell">' . ($data['column'] instanceof Column ? htmlspecialchars($data['column']->getName()) : '') . ', reordering ' . var_export($data['isReordering'], true) . '</th>', scopes: HookedLarderJarTable::class);
    }
}
