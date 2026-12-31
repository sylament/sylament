<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Sylament\Support\Components\Concerns\CanBeCopied;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasColorItems;

class ColorColumn extends Column
{
    use CanBeCopied;
    use CanWrap;
    use HasColorItems;

    protected string $template = '@SylamentTables/partials/ColorColumn/index.html.twig';
}
