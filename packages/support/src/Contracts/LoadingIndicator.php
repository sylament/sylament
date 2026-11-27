<?php

declare(strict_types=1);

namespace Sylament\Support\Contracts;

use Sylament\Support\Twig\ComponentAttributeBag;

interface LoadingIndicator
{
    public function toHtml(ComponentAttributeBag $attributes): string;
}
