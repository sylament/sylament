<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;

return Group::make()
    ->relationship('seo')
    ->components([
        TextInput::make('title'),
        Textarea::make('description'),
    ]);
