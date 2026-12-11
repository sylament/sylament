<?php

declare(strict_types=1);

namespace App\Sylament\Tables\Columns;

use Closure;
use Sylament\Tables\Columns\Column;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class CaptionedProgressColumn extends Column
{
    protected string $template = 'sylament/tables/columns/captioned-progress-column.html.twig';

    protected string|TranslatableInterface|Closure|null $caption = null;

    public function caption(
        string|TranslatableInterface|Closure|null $caption,
    ): static {
        $this->caption = $caption;

        return $this;
    }

    public function getCaption(): string|Markup|null
    {
        return $this->translateText($this->evaluate($this->caption));
    }
}

return CaptionedProgressColumn::class;
