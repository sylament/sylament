<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use BackedEnum;
use Sylament\Support\Twig\Template;
use Twig\Markup;

trait HasIcons
{
    /**
     * @var array<string, string|BackedEnum|Markup|Template>
     */
    protected array $icons = [];

    /**
     * @param array<string, string|BackedEnum|Markup|Template> $icons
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
        $icons = [];

        foreach ($this->icons as $alias => $icon) {
            $icons[$alias] = $this->renderTemplate($icon);
        }

        return $icons;
    }

    /**
     * @internal the map as set, which the icon lock reads outside any request, where a template must not render
     *
     * @return array<string, string|BackedEnum|Markup|Template>
     */
    public function getRawIcons(): array
    {
        return $this->icons;
    }
}
