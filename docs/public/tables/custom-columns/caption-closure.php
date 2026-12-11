<?php

declare(strict_types=1);

use App\Sylament\Tables\Columns\CaptionedProgressColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        CaptionedProgressColumn::make('completion')
            ->caption(
                fn(mixed $state): string => $state >= 100 ? 'Done' : 'In progress',
            ),
    ]);
