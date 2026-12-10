<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;

return Radio::make('visibility')
    ->options([
        'public' => 'Everyone',
        'unlisted' => 'Anyone with the link',
        'private' => 'Only me',
    ])
    ->descriptions([
        'public' => 'Listed on your blog and in search results.',
        'unlisted' => 'Hidden from the blog, open to anyone with the URL.',
        'private' => 'Visible only to you.',
    ]);
