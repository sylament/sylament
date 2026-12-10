<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;

return Radio::make('category')
    ->options([
        'news' => 'News',
        'tutorial' => 'Tutorial',
        'release' => 'Release',
        'opinion' => 'Opinion',
        'interview' => 'Interview',
        'podcast' => 'Podcast',
    ])
    ->columns(2);
