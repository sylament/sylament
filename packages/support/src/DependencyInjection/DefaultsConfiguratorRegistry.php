<?php

declare(strict_types=1);

namespace Sylament\Support\DependencyInjection;

use Sylament\Support\Contracts\ConfiguresDefaults;

/**
 * @internal support's `boot()` runs it; an application implements `ConfiguresDefaults` instead.
 */
final readonly class DefaultsConfiguratorRegistry
{
    /**
     * @param iterable<ConfiguresDefaults> $configurators
     */
    public function __construct(
        private iterable $configurators,
    ) {
    }

    public function configureDefaults(): void
    {
        foreach ($this->configurators as $configurator) {
            $configurator->configureDefaults();
        }
    }
}
