<?php

declare(strict_types=1);

use App\Entity\Tag;
use Sylament\Forms\Components\CheckboxList;

return CheckboxList::make('tags')
    ->relationship('tags', 'name')
    ->getOptionDescriptionFromRecordUsing(
        fn(Tag $record): ?string => $record->getDescription(),
    );
