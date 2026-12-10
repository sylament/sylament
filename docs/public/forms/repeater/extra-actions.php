<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->default([
        ['title' => 'Symfony', 'url' => 'https://symfony.com'],
        ['title' => 'Twig', 'url' => 'https://twig.symfony.com'],
    ])
    ->extraItemActions([
        Action::make('visit')
            ->label('Visit the link')
            ->icon('heroicons:arrow-top-right-on-square')
            ->url(
                fn(array $schemaState) => $schemaState['url'] ?? '',
                shouldOpenInNewTab: true,
            ),
    ])
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
