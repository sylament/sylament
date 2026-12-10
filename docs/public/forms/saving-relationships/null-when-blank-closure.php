<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;

use function Sylament\Support\blank;

return Group::make()
    ->statePath('seo')
    ->nullWhenBlank(fn(array $state): bool => blank($state['title']))
    ->components([
        TextInput::make('title'),
        Textarea::make('description'),
    ]);
