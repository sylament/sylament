<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

/**
 * A tone backed by the color a swatch paints: `Indigo` by a hex value, `BrandBlue` by a name
 * no CSS color syntax admits.
 */
enum SwatchTone: string
{
    case Indigo = '#4f46e5';
    case BrandBlue = 'brand-blue';
}
