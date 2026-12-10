<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->default([
        ['title' => 'Symfony', 'url' => 'https://symfony.com'],
        ['title' => 'Twig', 'url' => 'https://twig.symfony.com'],
    ])
    ->itemLabel(
        fn(array $state) => $state['title'] ?? '',
    )
    ->components([
        TextInput::make('title')
            ->live(onBlur: true),
        TextInput::make('url'),
    ]);
