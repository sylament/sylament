<?php

declare(strict_types=1);

use Sylament\Forms\Components\TagsInput;
use Symfony\Component\Validator\Constraints\Length;

return [
    TagsInput::make('keywords')
        ->nestedRecursiveConstraint(new Length(max: 20)),
];
