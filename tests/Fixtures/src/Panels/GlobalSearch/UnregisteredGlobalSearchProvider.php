<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GlobalSearch;

use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A provider no service registers.
 */
#[Exclude]
final class UnregisteredGlobalSearchProvider implements GlobalSearchProvider
{
    public function getResults(string $query): GlobalSearchResults
    {
        return GlobalSearchResults::make();
    }
}
