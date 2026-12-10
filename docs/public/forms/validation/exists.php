<?php

declare(strict_types=1);

use App\Entity\Author;
use Sylament\Forms\Components\TextInput;

return TextInput::make('author_email')
    ->exists(entity: Author::class, property: 'email');
