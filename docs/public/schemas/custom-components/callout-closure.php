<?php

declare(strict_types=1);

use App\Entity\Post;
use App\Sylament\Schemas\Components\Callout;
use Sylament\Forms\Components\TextInput;

return Callout::make(
    fn(?Post $record): string => $record?->getTitle() ?? 'New post',
)
    ->components([
        TextInput::make('title'),
    ]);
