<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return [
    Select::make('tags')
        ->options([
            'bug' => 'Bug',
            'docs' => 'Documentation',
            'feature' => 'Feature',
            'security' => 'Security',
        ])
        ->multiple()
        ->minItems(2)
        ->maxItems(3),
];
