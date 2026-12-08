<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('status')
    ->options([
        'draft' => 'Draft',
        'reviewing' => 'In review',
        'published' => 'Published',
    ]);
