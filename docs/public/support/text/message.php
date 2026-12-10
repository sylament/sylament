<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

use function Symfony\Component\Translation\t;

return TextInput::make('title')
    ->label(t('Headline'));
