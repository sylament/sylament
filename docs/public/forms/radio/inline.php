<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;

return Radio::make('visibility')
    ->options([
        'public' => 'Everyone',
        'unlisted' => 'Anyone with the link',
        'private' => 'Only me',
    ])
    ->inline();
