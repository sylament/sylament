<?php

declare(strict_types=1);

namespace App\Service;

use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;

final readonly class BrandContrast
{
    public function __construct(
        private ColorManager $colors,
    ) {}

    public function readsWithWhiteText(string $name): bool
    {
        $palette = $this->colors->getColor($name);

        return $palette !== null
            && Color::isTextContrastRatioAccessible('#ffffff', $palette[600]);
    }
}

return BrandContrast::class;
