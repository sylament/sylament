<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('save')
    ->template('actions/save-button.html.twig')
    ->templateData([
        'shortcut' => 'Ctrl S',
    ]);
