<?php

declare(strict_types=1);

use Sylament\Actions\Action;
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
    ->bulkToggleable()
    ->selectAllAction(
        fn(Action $action): Action => $action
            ->label('Select all topics'),
    )
    ->deselectAllAction(
        fn(Action $action): Action => $action
            ->label('Clear all topics'),
    );
