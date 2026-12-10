<?php

declare(strict_types=1);

use Sylament\Schemas\Components\View;

return View::make('sylament/schemas/components/stats.html.twig')
    ->templateData([
        'stats' => [
            'Posts' => 128,
            'Authors' => 12,
            'Tags' => 34,
        ],
    ])
    ->columns(3);
