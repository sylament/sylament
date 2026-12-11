<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Textarea;

return Action::make('writeNotes')
    ->schema([
        Textarea::make('notes')
            ->rows(30),
    ])
    ->stickyModalHeader()
    ->stickyModalFooter()
    ->successNotificationTitle('Notes saved');
