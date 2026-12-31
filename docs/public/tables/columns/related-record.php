<?php

declare(strict_types=1);

use App\Entity\Tag;
use Sylament\Support\Colors\Color;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('tags.name')
            ->badge()
            ->color(fn(Tag $relatedRecord): array => Color::hex(
                $relatedRecord->getColor(),
            )),
    ]);
