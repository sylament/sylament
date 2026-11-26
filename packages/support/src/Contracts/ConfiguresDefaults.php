<?php

declare(strict_types=1);

namespace Sylament\Support\Contracts;

/**
 * An application service that sets app-wide defaults: Filament's static setters
 * (`Page::alignFormActionsEnd()`) and app-wide `configureUsing()` calls.
 *
 * `configureDefaults()` runs once per kernel boot, after Sylament's static instances
 * boot and before any request, so a long-lived kernel that handles many requests
 * registers each default once.
 */
interface ConfiguresDefaults
{
    public function configureDefaults(): void;
}
