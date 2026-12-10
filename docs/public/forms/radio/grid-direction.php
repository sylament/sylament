<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;
use Sylament\Support\Enums\GridDirection;

return Radio::make('category')
    ->options([
        'news' => 'News',
        'tutorial' => 'Tutorial',
        'release' => 'Release',
        'opinion' => 'Opinion',
        'interview' => 'Interview',
        'podcast' => 'Podcast',
    ])
    ->columns(2)
    ->gridDirection(GridDirection::Row);
