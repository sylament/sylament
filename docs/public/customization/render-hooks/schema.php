<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\RenderHook;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return [
    TextInput::make('title'),

    RenderHook::make('app::post-form.after-title'),

    Tabs::make('Post')
        ->tabs([
            Tab::make('Content')
                ->components([
                    TextInput::make('slug'),
                ]),
        ])
        ->endRenderHooks(['app::post-form.tabs.end']),
];
