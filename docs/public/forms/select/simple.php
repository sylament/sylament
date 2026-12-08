<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('status')
    ->options([
        'draft' => 'Draft',
        'in_review' => 'In review',
        'published' => 'Published',
    ]);
