<?php

declare(strict_types=1);

namespace App\Colors;

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Components\BadgeComponent;
use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Contracts\HasDefaultGrayColor;
use Sylament\Support\Colors\Maps\ComponentColorMap;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: BadgeComponent::class)]
final readonly class HighContrastBadge implements HasColor, HasDefaultGrayColor
{
    public function __construct(
        private ColorManager $colors,
    ) {}

    /**
     * @param array<int, string> $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array
    {
        $gray = $this->colors->getColor('gray') ?? Color::Zinc;

        return ComponentColorMap::make($color)
            ->slot(
                'text',
                surface: $color[50],
                minRatio: Color::WCAG_AAA_TEXT,
                fallback: 950,
            )
            ->slot(
                'dark:text',
                surface: $gray[600],
                minRatio: Color::WCAG_AAA_TEXT,
                maxShade: 500,
                shouldStartFromDarkest: true,
                fallback: 100,
            )
            ->get();
    }
}

return HighContrastBadge::class;
