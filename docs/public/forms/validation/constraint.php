<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Symfony\Component\Validator\Constraints\Iban;

return TextInput::make('iban')
    ->label('IBAN')
    ->constraint(new Iban());
