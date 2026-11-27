<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use BackedEnum;
use Twig\Markup;

trait HasIcons
{
    /**
     * @var array<string, string|BackedEnum|Markup>
     */
    protected array $icons = [];

    /**
     * @param array<string, string|BackedEnum|Markup> $icons
     */
    public function icons(array $icons): static
    {
        $this->icons = [
            ...$this->icons,
            ...$icons,
        ];

        return $this;
    }

    /**
     * @return array<string, string|BackedEnum|Markup>
     */
    public function getIcons(): array
    {
        return $this->icons;
    }
}
