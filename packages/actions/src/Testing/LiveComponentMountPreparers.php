<?php

declare(strict_types=1);

namespace Sylament\Actions\Testing;

use Sylament\Actions\Testing\Contracts\PreparesLiveComponentMount;

/**
 * Runs every mount preparer the container tags, in the order it collects them, each on the data the one before it
 * returned.
 *
 * @internal a test-only service, removed from every container that is not a test container
 */
class LiveComponentMountPreparers
{
    /**
     * @param iterable<PreparesLiveComponentMount> $preparers
     */
    public function __construct(
        private readonly iterable $preparers,
    ) {}

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function prepare(string $name, array $data): array
    {
        foreach ($this->preparers as $preparer) {
            $data = $preparer->prepare($name, $data);
        }

        return $data;
    }
}
