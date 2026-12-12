<?php

declare(strict_types=1);

namespace App\Twig;

use App\Sylament\Resources\Posts\Pages\EditPost;
use App\Sylament\Resources\Posts\Pages\ListPosts;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tables\Twig\TablesRenderHook;

use function Sylament\Support\template;

final class PostRenderHookProvider extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
            fn(): Template => template('render-hooks/post-help.html.twig'),
            scopes: EditPost::class,
        );

        $view->registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn(): Template => template('render-hooks/post-legend.html.twig'),
            scopes: ListPosts::class,
        );
    }
}

return PostRenderHookProvider::class;
