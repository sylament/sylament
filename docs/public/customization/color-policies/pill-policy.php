<?php

declare(strict_types=1);

namespace App\Colors;

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Maps\ButtonComponentColorMap;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
final class PillComponent implements HasColor
{
    /**
     * @param array<int, string> $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array
    {
        return ButtonComponentColorMap::make($color)
            ->minContrastRatio(Color::WCAG_AA_TEXT)
            ->lightBackground(bg: 700, hover: 600)
            ->lightBackground(bg: 400, hover: 300, alternateHover: 500)
            ->darkBackground(bg: 700, hover: 600, alternateHover: 800)
            ->get();
    }
}

return PillComponent::class;
