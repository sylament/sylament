<?php

declare(strict_types=1);

use Sylament\Forms\Components\CheckboxList;

return CheckboxList::make('topics')
    ->options([
        'php' => 'PHP',
        'symfony' => 'Symfony',
        'twig' => 'Twig',
        'doctrine' => 'Doctrine',
        'testing' => 'Testing',
        'security' => 'Security',
    ])
    ->bulkToggleable();
