<?php

declare(strict_types=1);

namespace App\Sylament;

use Sylament\Support\Contracts\ConfiguresDefaults;
use Sylament\Tables\Columns\Column;

final class TableDefaults implements ConfiguresDefaults
{
    public function configureDefaults(): void
    {
        Column::configureUsing(
            fn(Column $column): Column => $column
                ->toggleable(),
        );
    }
}

return TableDefaults::class;
