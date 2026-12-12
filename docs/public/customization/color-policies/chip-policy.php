<?php

declare(strict_types=1);

namespace App\Colors;

use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Maps\ComponentColorMap;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
final class ChipComponent implements HasColor
{
    /**
     * @param array<int, string> $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array
    {
        return ComponentColorMap::make($color)
            ->slot('text', surface: $color[100], fallback: 900)
            ->slot(
                'dark:text',
                surface: $color[900],
                shouldStartFromDarkest: true,
                fallback: 100,
            )
            ->get();
    }
}

return ChipComponent::class;
