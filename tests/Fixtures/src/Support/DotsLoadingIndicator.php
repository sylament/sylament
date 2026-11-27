<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use Sylament\Support\Contracts\LoadingIndicator;
use Sylament\Support\Twig\ComponentAttributeBag;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * An application's own spinner, aliased to the contract as an application aliases it; only the
 * `aliased_loading_indicator` environment takes the alias, so every other render keeps the default.
 */
#[AsAlias(LoadingIndicator::class, when: 'aliased_loading_indicator')]
final class DotsLoadingIndicator implements LoadingIndicator
{
    public function toHtml(ComponentAttributeBag $attributes): string
    {
        return sprintf('<span %s><i></i><i></i><i></i></span>', $attributes->merge(['data-fixture-spinner' => 'dots'])->toHtml());
    }
}
