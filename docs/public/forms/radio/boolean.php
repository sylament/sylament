<?php

declare(strict_types=1);

use Sylament\Forms\Components\Radio;

return Radio::make('comments_open')
    ->boolean(trueLabel: 'Open', falseLabel: 'Closed');
