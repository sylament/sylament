<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->default([
        ['title' => 'Symfony', 'url' => 'https://symfony.com'],
        ['title' => 'Twig', 'url' => 'https://twig.symfony.com'],
        ['title' => 'Doctrine', 'url' => 'https://doctrine-project.org'],
    ])
    ->itemLabel(
        fn(array $state) => $state['title'] ?? '',
    )
    ->collapsed()
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
