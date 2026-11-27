<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;

trait HasImportmap
{
    /**
     * @var string|array<string>|Closure
     */
    protected string|array|Closure $importmapEntrypoints = ['sylament'];

    /**
     * @param string|array<string>|Closure $entrypoints
     */
    public function importmap(string|array|Closure $entrypoints): static
    {
        $this->importmapEntrypoints = $entrypoints;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getImportmapEntrypoints(): array
    {
        $entrypoints = $this->evaluate($this->importmapEntrypoints);

        return array_values(is_array($entrypoints) ? $entrypoints : [$entrypoints]);
    }
}
