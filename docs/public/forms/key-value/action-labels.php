<?php

declare(strict_types=1);

use Sylament\Forms\Components\KeyValue;

return KeyValue::make('headers')
    ->reorderable()
    ->addActionLabel('Add header')
    ->deleteActionLabel('Remove header')
    ->reorderActionLabel('Move header');
