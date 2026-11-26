<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasBrandName
{
    protected string|Markup|Template|TranslatableInterface|Closure|null $brandName = null;

    public function brandName(string|Markup|Template|TranslatableInterface|Closure|null $name): static
    {
        $this->brandName = $name;

        return $this;
    }

    public function getBrandName(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->brandName)));
    }
}
