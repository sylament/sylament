<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Twig\Markup;

return TextInput::make('title')
    ->helperText(new Markup('Write it in <em>title case</em>.', 'UTF-8'));
