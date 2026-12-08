<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('tags')
    ->options([
        'bug' => 'Bug',
        'docs' => 'Documentation',
        'feature' => 'Feature',
        'security' => 'Security',
    ])
    ->multiple()
    ->maxItems(2)
    ->maxItemsMessage('Choose at most two tags.');
