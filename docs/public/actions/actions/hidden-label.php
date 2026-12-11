<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('delete')
    ->label('Delete post')
    ->icon('heroicons:trash')
    ->hiddenLabel();
