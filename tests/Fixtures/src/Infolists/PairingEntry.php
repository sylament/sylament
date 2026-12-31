<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Infolists\Components\Entry;
use Traversable;

/**
 * An entry that draws each value of a list with the related record it was read off, both handed to its tooltip, as an
 * entry over a list does.
 */
class PairingEntry extends Entry
{
    protected string $template = '@Fixtures/infolists/PairingEntry.html.twig';

    /**
     * @return list<array{state: mixed, relatedRecord: object|null}>
     */
    public function getPairs(): array
    {
        $state = $this->getState();
        $items = $state instanceof Traversable ? iterator_to_array($state, false) : array_values((array) $state);

        return array_map(
            static fn(mixed $item, ?object $relatedRecord): array => ['state' => $item, 'relatedRecord' => $relatedRecord],
            $items,
            $this->getRelatedRecordsForState($items),
        );
    }
}
