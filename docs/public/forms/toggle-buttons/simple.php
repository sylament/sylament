<?php

declare(strict_types=1);

use Sylament\Forms\Components\ToggleButtons;

return ToggleButtons::make('priority')
    ->options([
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
    ]);
