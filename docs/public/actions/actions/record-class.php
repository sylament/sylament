<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;

return CreateAction::make()
    ->recordClass(Post::class)
    ->schema([
        TextInput::make('title'),
        DateTimePicker::make('publishedAt'),
    ]);
