<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('severity')
    ->options([
        'minor' => '<strong>Minor</strong>: a typo or a cosmetic issue',
        'major' => '<strong>Major</strong>: a feature does not work',
    ])
    ->allowHtml();
