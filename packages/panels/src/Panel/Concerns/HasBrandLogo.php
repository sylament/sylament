<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Twig\Markup;

trait HasBrandLogo
{
    protected string|Markup|Template|Closure|null $brandLogo = null;

    protected string|Closure|null $brandLogoHeight = null;

    protected string|Markup|Template|Closure|null $darkModeBrandLogo = null;

    public function brandLogo(string|Markup|Template|Closure|null $logo): static
    {
        $this->brandLogo = $logo;

        return $this;
    }

    public function brandLogoHeight(string|Closure|null $height): static
    {
        $this->brandLogoHeight = $height;

        return $this;
    }

    public function darkModeBrandLogo(string|Markup|Template|Closure|null $logo): static
    {
        $this->darkModeBrandLogo = $logo;

        return $this;
    }

    public function getBrandLogo(): string|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->brandLogo));
    }

    public function getBrandLogoHeight(): ?string
    {
        return $this->evaluate($this->brandLogoHeight);
    }

    public function getDarkModeBrandLogo(): string|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->darkModeBrandLogo));
    }
}
