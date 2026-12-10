<?php

declare(strict_types=1);

use Sylament\Forms\Components\ToggleButtons;

return ToggleButtons::make('status')
    ->options([
        'draft' => 'Draft',
        'in_review' => 'In review',
        'published' => 'Published',
    ])
    ->tooltips([
        'draft' => 'Only you can see the post.',
        'in_review' => 'An editor reads the post before it goes live.',
        'published' => 'Every visitor can read the post.',
    ]);
