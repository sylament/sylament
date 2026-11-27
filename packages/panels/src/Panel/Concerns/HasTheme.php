<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

trait HasTheme
{
    protected ?string $theme = null;

    public function theme(string $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    public function getTheme(): ?string
    {
        return $this->theme;
    }
}
