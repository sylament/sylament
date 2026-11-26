<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The {@see QueryStringJarFilterTable} overriding Filament's query-string normalisation
 * with its own reading, in which a `'true'` means `false`, so only an override that runs
 * turns `filters[sealedOn][value]=true` into the unsealed jars.
 */
#[AsLiveComponent(name: 'Tables:OverriddenQueryStringJarFilterTable', template: '@Fixtures/tables/table.html.twig')]
class OverriddenQueryStringJarFilterTable extends QueryStringJarFilterTable
{
    /**
     * @template TKey of array-key
     *
     * @param array<TKey, mixed> $data
     *
     * @param-out array<TKey, mixed> $data
     */
    protected function normalizeTableFilterValuesFromQueryString(array &$data): void
    {
        foreach ($data as &$value) {
            if (is_array($value)) {
                $this->normalizeTableFilterValuesFromQueryString($value);
            } elseif ($value === 'true') {
                $value = false;
            }
        }
    }
}
