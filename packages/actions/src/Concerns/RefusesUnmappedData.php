<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use LogicException;
use Sylament\Schemas\Schema;

/**
 * @internal the default write closures of CreateAction, EditAction and ReplicateAction
 */
trait RefusesUnmappedData
{
    /**
     * Refuse by name every path `mutateDataUsing()` added to the data it was
     * handed that no component of the schema maps, which the default write
     * would drop.
     *
     * @param array<string, mixed> $data the hook's answer
     * @param string $wayOut where the action sets a value the user must not choose
     *
     * @throws LogicException when the hook added a path no component of the schema maps
     */
    protected function refuseUnmappedData(Schema $schema, array $data, string $wayOut = 'take the write over with using()'): void
    {
        $paths = $schema->findUnmappedAdditions($this->getUnmutatedData(), $data);

        if ($paths === []) {
            return;
        }

        throw new LogicException(sprintf(
            'The %s added [%s] in %s, but no component of its %s maps those paths, so the default write would drop them. Map each with a component for a value the user may choose, with required(false) where the record would otherwise require it, or %s: a user can write every field, a Hidden one included.',
            sprintf('[%s] action', $this->getName()),
            implode(', ', $paths),
            'mutateDataUsing()',
            'schema',
            $wayOut,
        ));
    }
}
