<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;

return Radio::make('status')
    ->options([
        'draft' => 'Draft',
        'in_review' => 'In review',
        'published' => 'Published',
    ]);
