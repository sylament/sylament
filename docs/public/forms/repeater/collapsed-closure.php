<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Schema;

return Repeater::make('links')
    ->default([
        ['title' => 'Symfony', 'url' => 'https://symfony.com'],
        ['title' => 'Twig', 'url' => 'https://twig.symfony.com'],
        ['title' => '', 'url' => ''],
    ])
    ->itemLabel(
        fn(array $state) => $state['title'] ?? '',
    )
    ->collapsed(
        fn(Schema $item): bool => ($item->getRawState()['title'] ?? '') !== '',
    )
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
