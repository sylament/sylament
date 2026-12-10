<?php

declare(strict_types=1);

namespace App\State;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\State\Casts\Contracts\StateCast;

class CentsStateCast implements StateCast
{
    public function get(mixed $state): ?int
    {
        if (! is_numeric($state)) {
            return null;
        }

        return (int) round((float) $state * 100);
    }

    public function set(mixed $state): ?string
    {
        if (! is_numeric($state)) {
            return null;
        }

        return number_format((float) $state / 100, 2, '.', '');
    }
}

return TextInput::make('price')
    ->numeric()
    ->default(1250)
    ->stateCast(new CentsStateCast());
