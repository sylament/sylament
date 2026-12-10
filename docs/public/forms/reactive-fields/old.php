<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\State\Set;

return [
    TextInput::make('title')
        ->live(onBlur: true)
        ->afterStateUpdated(
            fn(Set $set, ?string $old): mixed => $set('previous_title', $old),
        ),
    TextInput::make('previous_title')
        ->readOnly(),
];
