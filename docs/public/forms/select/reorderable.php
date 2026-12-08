<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('skills')
    ->options([
        'php' => 'PHP',
        'symfony' => 'Symfony',
        'twig' => 'Twig',
        'doctrine' => 'Doctrine',
    ])
    ->multiple()
    ->default(['symfony', 'php', 'twig'])
    ->reorderable();
