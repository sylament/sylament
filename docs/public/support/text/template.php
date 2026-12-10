<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

use function Sylament\Support\template;

return TextInput::make('title')
    ->helperText(template('post/title_help.html.twig', ['limit' => 60]));
