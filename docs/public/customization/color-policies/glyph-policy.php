<?php

declare(strict_types=1);

namespace App\Colors;

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Maps\IconButtonComponentColorMap;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
final readonly class GlyphComponent implements HasColor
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

        return IconButtonComponentColorMap::make($color)
            ->minContrastRatio(Color::WCAG_AA_TEXT)
            ->lightSurface($gray[50])
            ->darkSurface($gray[900])
            ->darkMaxShade(400)
            ->get();
    }
}

return GlyphComponent::class;
