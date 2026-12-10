<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\KeyValue;

return KeyValue::make('headers')
    ->reorderable()
    ->addAction(
        fn(Action $action): Action => $action
            ->icon('heroicons:plus-20-solid'),
    )
    ->deleteAction(
        fn(Action $action): Action => $action
            ->requiresConfirmation(),
    )
    ->reorderAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    );
