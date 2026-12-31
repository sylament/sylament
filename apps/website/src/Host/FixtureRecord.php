<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\State\RecordManager;

/**
 * The record a preview shows where it needs one and the example names only its entity: the first by key.
 */
final class FixtureRecord
{
    /**
     * @param class-string $class
     */
    public static function first(ManagerRegistry $managerRegistry, string $class): object
    {
        $query = RecordManager::of($managerRegistry, $class)
            ->createQueryBuilder()
            ->select('record')
            ->from($class, 'record')
            ->setMaxResults(1);

        IdentifierConstraint::orderBy($query, 'record', $class, 'asc');

        $record = $query->getQuery()->getOneOrNullResult();

        return is_object($record) ? $record : throw new LogicException(sprintf('The fixture entity %s has no record to show.', $class));
    }
}
