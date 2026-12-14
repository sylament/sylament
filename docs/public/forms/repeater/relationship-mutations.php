<?php

declare(strict_types=1);

use App\Entity\PostSection;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;

return Repeater::make('sections')
    ->relationship()
    ->orderColumn('position')
    ->mutateRelationshipDataBeforeCreateUsing(
        fn(array $state): ?array => ($state['heading'] ?? '') !== ''
            ? $state
            : null,
    )
    ->mutateRelationshipDataBeforeSaveUsing(
        fn(
            array $state,
            PostSection $record,
        ): ?array => $record->getHeading() === 'Legal' ? null : $state,
    )
    ->components([
        TextInput::make('heading'),
        Textarea::make('body'),
    ]);
