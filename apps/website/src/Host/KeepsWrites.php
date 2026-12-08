<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Sylament\Website\Database\FixtureDatabase;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Carries a preview's committed writes from request to request in a signed prop: UX hydrates
 * it before any hook runs, so the request's database replays the log when it first opens, and
 * dehydrates it with this request's writes added.
 */
trait KeepsWrites
{
    /**
     * @var array<mixed>
     */
    #[LiveProp(hydrateWith: 'hydrateWrites', dehydrateWith: 'dehydrateWrites')]
    public array $writes = [];

    private FixtureDatabase $fixtureDatabase;

    #[Required]
    public function setFixtureDatabase(FixtureDatabase $fixtureDatabase): void
    {
        $this->fixtureDatabase = $fixtureDatabase;
    }

    /**
     * @param array<mixed> $writes
     *
     * @return array<mixed>
     */
    public function hydrateWrites(array $writes): array
    {
        $this->fixtureDatabase->receiveWrites($writes);

        return $writes;
    }

    /**
     * @param array<mixed> $writes
     *
     * @return array<mixed>
     */
    public function dehydrateWrites(array $writes): array
    {
        return $this->fixtureDatabase->writes();
    }
}
