<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        Action::make('rename')
            ->schema([
                TextInput::make('title'),
            ])
            ->fillForm(
                fn(Post $record): array => [
                    'title' => $record->getTitle(),
                ],
            )
            ->successNotificationTitle(
                fn(array $data): TranslatableMessage => t(
                    'Renamed to "%title%"',
                    [
                        '%title%' => $data['title'],
                    ],
                ),
            ),
    ]);
