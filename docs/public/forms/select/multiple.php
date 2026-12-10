<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('tags')
    ->options([
        'php' => 'PHP',
        'symfony' => 'Symfony',
        'twig' => 'Twig',
        'doctrine' => 'Doctrine',
        'testing' => 'Testing',
    ])
    ->multiple();
