<?php

declare(strict_types=1);

use App\Entity\Author;
use Sylament\Forms\Components\Select;

return Select::make('author')
    ->relationship('author', 'name')
    ->getOptionLabelFromRecordUsing(
        fn(Author $record): string => "{$record->getName()} ({$record->getEmail()})",
    );
