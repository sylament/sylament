<?php

declare(strict_types=1);

namespace Sylament\Support\Commands\Contracts;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * What `sylament:install --panels` runs, which `sylament/panels` provides.
 *
 * @internal
 */
interface InstallsPanels
{
    /**
     * Writes what a panel needs that the application lacks, then the provider of the panel it asks for.
     *
     * @return bool false when a step failed, which it reports
     */
    public function installPanels(SymfonyStyle $io, bool $isForced): bool;
}
