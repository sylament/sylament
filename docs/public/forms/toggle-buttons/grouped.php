<?php

declare(strict_types=1);

use Sylament\Forms\Components\ToggleButtons;

return ToggleButtons::make('status')
    ->options([
        'draft' => 'Draft',
        'in_review' => 'In review',
        'published' => 'Published',
    ])
    ->grouped();
