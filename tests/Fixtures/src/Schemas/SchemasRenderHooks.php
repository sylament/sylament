<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;

/**
 * The schemas area's hooks, under `fixture::` names no shipped template renders: one per scope `RenderHookScopesHost`'s
 * `RenderHook` reaches, one under both, and its Tabs' start and end hooks, the start one under the host's scope.
 */
final class SchemasRenderHooks extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook('fixture::schemas.render-hook', static fn (): string => '<p class="fixture-scope">host scope</p>', scopes: RenderHookScopesHost::class);
        $view->registerRenderHook('fixture::schemas.render-hook', static fn (): string => '<p class="fixture-scope">own scope</p>', scopes: 'fixture-own-scope');
        $view->registerRenderHook('fixture::schemas.render-hook', static fn (): string => '<p class="fixture-scope">both scopes</p>', scopes: ['fixture-own-scope', RenderHookScopesHost::class]);

        $view->registerRenderHook('fixture::schemas.tabs.start', static fn (): string => '<span class="fixture-tabs-hook">tabs start</span>', scopes: RenderHookScopesHost::class);
        $view->registerRenderHook('fixture::schemas.tabs.end', static fn (): string => '<span class="fixture-tabs-hook">tabs end</span>');
    }
}
