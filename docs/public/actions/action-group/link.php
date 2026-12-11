<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;
use Sylament\Support\Enums\IconSize;

return Actions::make([
    ActionGroup::make([
        Action::make('publish'),
        Action::make('archive'),
    ])
        ->link()
        ->label('More')
        ->icon('heroicons:chevron-down-20-solid')
        ->iconSize(IconSize::Large)
        ->tooltip('Publish or archive the post'),
]);
