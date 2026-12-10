<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\State\Set;

return [
    TextInput::make('title')
        ->live()
        ->afterStateUpdated(
            fn(Set $set, ?string $state): mixed => $set('meta_title', $state),
        ),
    TextInput::make('meta_title')
        ->label('SEO title'),
];
