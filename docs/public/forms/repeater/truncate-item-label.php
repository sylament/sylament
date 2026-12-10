<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->default([
        [
            'title' => 'The Symfony documentation, with a guide for every component and every bundle that an application uses',
            'url' => 'https://symfony.com/doc',
        ],
    ])
    ->itemLabel(
        fn(array $state) => $state['title'] ?? '',
    )
    ->truncateItemLabel(false)
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
