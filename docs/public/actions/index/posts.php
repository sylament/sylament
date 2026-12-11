<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Actions\BulkActionGroup;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->headerActions([
        CreateAction::make()
            ->schema([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]),
    ])
    ->recordActions([
        Action::make('preview')
            ->url(
                fn(?Post $record): string => 'https://example.com/blog/'
                    . $record?->id,
            )
            ->openUrlInNewTab(),
        EditAction::make()
            ->schema([
                TextInput::make('title'),
            ]),
        DeleteAction::make(),
    ])
    ->toolbarActions([
        BulkActionGroup::make([
            DeleteBulkAction::make(),
        ]),
    ]);
