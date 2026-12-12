<?php

declare(strict_types=1);

namespace App\Twig;

use Sylament\Support\Contracts\LoadingIndicator;
use Sylament\Support\Twig\ComponentAttributeBag;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(LoadingIndicator::class)]
final class RingLoadingIndicator implements LoadingIndicator
{
    public function toHtml(ComponentAttributeBag $attributes): string
    {
        $attributes = $attributes->merge(['aria-hidden' => 'true']);

        return <<<HTML
            <svg viewBox="0 0 24 24" fill="none" {$attributes->toHtml()}>
                <circle
                    cx="12"
                    cy="12"
                    r="9"
                    stroke="currentColor"
                    stroke-width="3"
                    stroke-dasharray="40 17"
                />
            </svg>
            HTML;
    }
}

return RingLoadingIndicator::class;
