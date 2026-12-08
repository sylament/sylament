<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('is_featured')
    ->label('Featured')
    ->boolean();
