<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return [
    Select::make('country')
        ->options([
            'at' => 'Austria',
            'cz' => 'Czechia',
            'sk' => 'Slovakia',
        ])
        ->searchable()
        ->searchPrompt('Search countries')
        ->noSearchResultsMessage('No country matches your search.'),
    Select::make('assignee')
        ->options([])
        ->searchable()
        ->noOptionsMessage('Invite a teammate to assign the task.'),
];
