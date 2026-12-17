<?php

declare(strict_types=1);

namespace Sylament\Panels\Models\Contracts;

use Twig\Markup;

interface HasName
{
    public function getSylamentName(): string|Markup;
}
