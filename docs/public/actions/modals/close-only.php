<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('releaseNotes')
    ->modalHeading('Release notes')
    ->modalDescription('Version 2.4 adds scheduled publishing.')
    ->modalSubmitAction(false)
    ->modalCancelAction(
        fn(Action $action): Action => $action
            ->label('Close'),
    );
