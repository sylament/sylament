<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;

return TextInput::make('seo_title')
    ->loadStateFromRelationshipsUsing(
        fn(Post $record): ?string => $record->getSeo()?->getTitle(),
    )
    ->saveRelationshipsUsing(
        fn(Post $record, ?string $state) => $record->changeSeoTitle($state),
    );
