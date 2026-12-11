<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        Action::make('publish')
            ->modalHeading(
                fn(Post $record): TranslatableMessage => t(
                    'Publish "%title%"?',
                    [
                        '%title%' => $record->getTitle(),
                    ],
                ),
            )
            ->successNotificationTitle('Post published'),
    ]);
