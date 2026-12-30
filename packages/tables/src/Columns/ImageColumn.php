<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Closure;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasImageItems;
use Sylament\Support\Enums\TextSize;

class ImageColumn extends Column
{
    use CanWrap;
    use HasImageItems;

    protected string $template = '@SylamentTables/partials/ImageColumn/index.html.twig';

    public function limitedRemainingText(bool|Closure $condition = true, TextSize|string|Closure|null $size = null): static
    {
        $this->hasLimitedRemainingText = $condition;
        $this->limitedRemainingTextSize($size);

        return $this;
    }

    protected function getDefaultImageHeight(bool $isStacked): string
    {
        return $isStacked ? '2rem' : '2.5rem';
    }
}
