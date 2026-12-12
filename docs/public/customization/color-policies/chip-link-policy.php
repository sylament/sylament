<?php

declare(strict_types=1);

namespace App\Colors;

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Maps\ComponentColorMap;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
final readonly class ChipLinkComponent implements HasColor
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
            ->slot('text', surface: $gray[50])
            ->slot(
                'hover:text',
                surface: $gray[50],
                minRatio: Color::WCAG_AAA_TEXT,
                fallback: 950,
            )
            ->slot(
                'dark:text',
                surface: $gray[900],
                maxShade: 400,
                shouldStartFromDarkest: true,
                fallback: 200,
            )
            ->slot(
                'dark:hover:text',
                surface: $gray[900],
                minRatio: Color::WCAG_AAA_TEXT,
                maxShade: 300,
                shouldStartFromDarkest: true,
                fallback: 100,
            )
            ->get();
    }
}

return ChipLinkComponent::class;
