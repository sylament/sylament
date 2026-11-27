<?php

declare(strict_types=1);

namespace Sylament\Panels\FontProviders\Contracts;

use Twig\Markup;

interface FontProvider
{
    public function getHtml(string $family, ?string $url = null): Markup;
}
