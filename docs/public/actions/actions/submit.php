<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('save')
    ->label('Save post')
    ->submit('post-form')
    ->formId('post-form');
