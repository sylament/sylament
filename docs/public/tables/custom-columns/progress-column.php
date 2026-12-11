<?php

declare(strict_types=1);

namespace App\Sylament\Tables\Columns;

use Sylament\Tables\Columns\Column;

class ProgressColumn extends Column
{
    protected string $template = 'sylament/tables/columns/progress-column.html.twig';
}

return ProgressColumn::class;
