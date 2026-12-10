<?php

declare(strict_types=1);

namespace App\Sylament;

use Sylament\Forms\Components\TextInput;
use Sylament\Support\Contracts\ConfiguresDefaults;

final class ComponentDefaults implements ConfiguresDefaults
{
    public function configureDefaults(): void
    {
        TextInput::configureUsing(
            fn(TextInput $input): TextInput => $input
                ->maxLength(255),
        );
    }
}

return ComponentDefaults::class;
