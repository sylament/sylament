<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;

return Group::make([
    TextInput::make('name'),
    TextInput::make('email'),
    Textarea::make('bio')
        ->inlineLabel(false),
])
    ->inlineLabel();
