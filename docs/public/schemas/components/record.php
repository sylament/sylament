<?php

declare(strict_types=1);

use App\Entity\Author;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;

return Group::make()
    ->record(Author::class)
    ->components([
        TextInput::make('email')
            ->unique(),
    ]);
